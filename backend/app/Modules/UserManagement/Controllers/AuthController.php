<?php

declare(strict_types=1);

namespace App\Modules\UserManagement\Controllers;

use App\DeveloperConsole\DeveloperActivityReaders;
use App\Modules\BackupVerification\Services\SignOutBackup;
use App\Modules\BackupVerification\Services\SignOutBackupTicket;
use App\Modules\UserManagement\Models\User;
use App\Modules\UserManagement\Services\AuthService;
use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditEvent;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\Http\Middleware\FixedSessionLifetime;
use App\Shared\Http\Middleware\IdleSignOut;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** `POST /api/auth/login`, `logout`, `GET /api/auth/me`, `POST /api/auth/password` (API-Contract Module 1). */
final class AuthController
{
    public function __construct(private readonly AuthService $auth) {}

    public function login(Request $request): JsonResponse
    {
        $request->validate(['username' => ['required', 'string', 'max:50'], 'password' => ['required', 'string', 'max:255']]);
        $user = $this->auth->attempt($request->string('username')->value(), $request->string('password')->value());

        // A fresh session: nothing from an earlier one (its idle clock, a pending authenticator) carries over.
        $request->session()->invalidate();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put(FixedSessionLifetime::KEY, now()->getTimestamp());
        $request->session()->put(FixedSessionLifetime::REVOCATION_VERSION, $user->session_revocation_version ?? 0);
        $request->session()->put(IdleSignOut::LAST, now()->getTimestamp());
        $request->session()->put(IdleSignOut::LIMIT, IdleSignOut::minutesFor($user));

        return response()->json(['data' => [
            'user' => self::sessionUser($user),
            'mustChangePassword' => $user->must_change_password,
            ...($user->requires_authenticator_setup ? ['requiresAuthenticatorSetup' => true] : []),
        ]]);
    }

    public function logout(Request $request, AuditLogger $audit, SignOutBackup $backup): Response
    {
        $request->validate(['reason' => ['nullable', 'string', 'in:Signed out (idle)']]);
        $user = self::user($request);
        $reference = SignOutBackupTicket::reference();
        $audit->record(new AuditEvent(
            actorId: (string) $user->id,
            actorRole: $user->role,
            action: AuditAction::Logout,
            targetType: null,
            targetId: null,
            targetLabel: $request->filled('reason') ? $request->string('reason')->value() : 'Signed out',
            at: CarbonImmutable::now(),
            summary: 'Logout reference '.$reference,
        ));
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        // The backup at sign-out (ADR-037, ADR-052) runs in its own process: signing out never waits for it.
        $backup->start($reference);

        return response()->noContent();
    }

    public function me(Request $request): JsonResponse
    {
        $user = self::user($request);

        return response()->json(['data' => [
            'user' => self::sessionUser($user),
            'mustChangePassword' => $user->must_change_password,
            ...($user->requires_authenticator_setup ? ['requiresAuthenticatorSetup' => true] : []),
            'idleSignoutMinutes' => IdleSignOut::minutesFor($user),
            'idleSecondsLeft' => IdleSignOut::secondsLeft($request),
        ]]);
    }

    public function password(Request $request): Response
    {
        $request->validate(['currentPassword' => ['nullable', 'string', 'max:255'], 'nextPassword' => ['required', 'string', 'max:255']]);
        $current = $request->filled('currentPassword') ? $request->string('currentPassword')->value() : null;
        $this->auth->changeOwnPassword(self::user($request), $current, $request->string('nextPassword')->value());

        return response()->noContent();
    }

    /** `SessionUser` in the frontend types. */
    /** @return array{id: string, name: string, role: string, requiresAuthenticatorSetup?: true, developerActivityReader?: true} */
    public static function sessionUser(User $user): array
    {
        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'role' => $user->role,
            ...($user->requires_authenticator_setup ? ['requiresAuthenticatorSetup' => true] : []),
            ...(app(DeveloperActivityReaders::class)->allows($user) ? ['developerActivityReader' => true] : []),
        ];
    }

    public static function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
