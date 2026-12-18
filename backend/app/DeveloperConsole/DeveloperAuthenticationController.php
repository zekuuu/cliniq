<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Shared\AuditLog\AuditAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Cookie;

final readonly class DeveloperAuthenticationController
{
    public const COOKIE = 'cliniq_developer';

    public function __construct(private DeveloperInstallation $installation, private DeveloperAudit $audit) {}

    public function challenge(): JsonResponse
    {
        $identity = $this->installation->identity();
        $challenge = $this->signIn($this->installation->sessions($identity))->challenge(now()->getTimestamp());
        if ($challenge === null) {
            $this->audit->record('sign-in', 'locked', AuditAction::Login);

            return response()->json(['message' => 'Developer sign-in is temporarily locked.'], 429);
        }

        return response()->json(['challenge' => $challenge]);
    }

    public function login(Request $request): JsonResponse
    {
        try {
            $proof = Validator::make($request->only(['challenge', 'signature', 'code']), [
                'challenge' => ['required', 'string', 'max:100'],
                'signature' => ['required', 'string', 'max:100'],
                'code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            ])->validate();
        } catch (ValidationException) {
            // Treat malformed proofs as failed attempts too, with the same response as a bad proof.
            $proof = [];
        }

        $identity = $this->installation->identity();
        $sessions = $this->installation->sessions($identity);
        $now = now()->getTimestamp();
        $key = $this->installation->machineKey();
        try {
            $result = $this->signIn($sessions)->attempt(
                is_string($proof['challenge'] ?? null) ? $proof['challenge'] : '',
                is_string($proof['signature'] ?? null) ? $proof['signature'] : '',
                is_string($proof['code'] ?? null) ? $proof['code'] : '',
                $identity->publicKey,
                $identity->sealedAuthenticator,
                $key,
                $now,
            );
        } finally {
            sodium_memzero($key);
        }

        if ($result['status'] !== 'signed-in') {
            $this->audit->record('sign-in', $result['status'], AuditAction::Login);

            return response()->json(['message' => 'Developer sign-in failed.'], $result['status'] === 'locked' ? 429 : 401);
        }

        $session = $result['session'];
        $token = $session['token'];
        unset($session['token']);
        try {
            $this->audit->record('sign-in', 'signed-in', AuditAction::Login);
        } catch (\Throwable $failure) {
            $sessions->revoke($token, $now);
            throw $failure;
        }

        return response()->json($session)->withCookie(self::cookie($token, $session['maximumExpiresAt']));
    }

    public function session(Request $request): JsonResponse
    {
        $token = $request->cookie(self::COOKIE);
        abort_unless(is_string($token), 401);
        $session = $this->installation->sessions($this->installation->identity())->check($token, now()->getTimestamp(), $request->isMethod('POST'));
        abort_if($session === null, 401);

        return response()->json($session);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->cookie(self::COOKIE);
        if (is_string($token) && $this->installation->sessions($this->installation->identity())->revoke($token, now()->getTimestamp())) {
            $this->audit->record('sign-out', 'signed-out', AuditAction::Logout);
        }

        return response()->json(null, 204)->withCookie(self::cookie('', 1));
    }

    public function sessions(Request $request): JsonResponse
    {
        $token = $request->cookie(self::COOKIE);
        abort_unless(is_string($token), 401);
        $sessions = $this->installation->sessions($this->installation->identity())->list($token, now()->getTimestamp());
        abort_if($sessions === null, 401);
        $this->audit->record('developer-sessions', 'viewed', AuditAction::View);

        return response()->json(['sessions' => $sessions]);
    }

    public function revoke(Request $request, string $session): JsonResponse
    {
        $token = $request->cookie(self::COOKIE);
        abort_unless(is_string($token), 401);
        $sessions = $this->installation->sessions($this->installation->identity());
        $now = now()->getTimestamp();
        abort_if($sessions->check($token, $now) === null, 401);
        if ($request->input('confirmation') !== 'SIGN OUT SESSION '.substr($session, 0, 12)) {
            return response()->json(['message' => 'Type the confirmation shown for this session.'], 422);
        }

        $this->audit->record('revoke-developer-session', 'started', AuditAction::Update);
        $removed = $sessions->revokeSession($token, $session, $now);
        if ($removed !== true) {
            $this->audit->record('revoke-developer-session', 'unavailable', AuditAction::Update);
            abort($removed === null ? 401 : 404);
        }
        $this->audit->record('revoke-developer-session', 'completed', AuditAction::Update);

        $response = response()->json(null, 204);
        if (hash_equals(DeveloperSessionStore::publicId(hash('sha256', $token)), $session)) {
            $response->withCookie(self::cookie('', 1));
        }

        return $response;
    }

    private function signIn(DeveloperSessionStore $sessions): DeveloperSignIn
    {
        return new DeveloperSignIn($sessions, challengeSeconds: 90, maximumFailures: 5, lockoutSeconds: 300);
    }

    private static function cookie(#[\SensitiveParameter] string $value, int $expires): Cookie
    {
        return new Cookie(self::COOKIE, $value, $expires, '/cliniq-dev', secure: true, sameSite: Cookie::SAMESITE_STRICT);
    }
}
