<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\UserManagement\Models\User;
use App\Modules\UserManagement\Services\LoginLockout;
use App\Modules\UserManagement\Services\UserService;
use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditEvent;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\AuditLog\AuditTarget;
use App\Shared\Support\Row;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

final readonly class DeveloperAccountsController
{
    private const CONFIRMATIONS = [
        'unlock' => 'UNLOCK ACCOUNT ',
        'reset-password' => 'RESET PASSWORD FOR ACCOUNT ',
        'reset-authenticator' => 'RESET AUTHENTICATOR FOR ACCOUNT ',
        'disable' => 'DISABLE ACCOUNT ',
        'enable' => 'ENABLE ACCOUNT ',
        'force-sign-out' => 'SIGN OUT ACCOUNT ',
    ];

    public function __construct(
        private UserService $users,
        private DeveloperAudit $activity,
        private AuditLogger $audit,
        private DeveloperActivityReaders $readers,
    ) {}

    public function index(): JsonResponse
    {
        $this->activity->record('accounts', 'viewed', AuditAction::View, AuditTarget::User);

        // Security state only, so the console can offer the actions that apply to each account.
        $security = User::query()->get(['id', 'locked_until', 'totp_confirmed_at', 'must_change_password'])->keyBy('id');

        return response()->json(['data' => array_map(static function (array $row) use ($security): array {
            $user = $security->get(is_string($row['id'] ?? null) ? (int) $row['id'] : 0);

            return $row + [
                'locked' => $user?->locked_until !== null && $user->locked_until->isFuture(),
                'authenticator' => $user?->totp_confirmed_at !== null,
                'passwordChangePending' => (bool) $user?->must_change_password,
            ];
        }, $this->users->list(true))]);
    }

    public function security(int $id, DeveloperClinicSessions $sessions): JsonResponse
    {
        $account = User::query()->findOrFail($id);
        $this->activity->record('account-security', 'viewed', AuditAction::View, AuditTarget::User, (string) $id);
        $tokens = Schema::hasTable('personal_access_tokens')
            ? DB::table('personal_access_tokens')->where('tokenable_id', $id)->where('tokenable_type', $account->getMorphClass())->latest('created_at')
                ->limit(100)->get(['created_at', 'expires_at', 'last_used_at'])->map(static fn (object $token): array => [
                    'createdAt' => Row::str($token, 'created_at'), 'expiresAt' => Row::str($token, 'expires_at'), 'lastUsedAt' => Row::str($token, 'last_used_at'),
                ])->all()
            : [];
        $lockouts = DB::table('audit_logs')->where('actor_user_id', $id)->where('action_type', 'login')
            ->where('summary', 'like', 'Account locked for %')->latest('occurred_at')->limit(20)->pluck('occurred_at')->map(Row::text(...))->all();

        return response()->json([
            'failedAttempts' => $account->failed_login_count,
            'lockedUntil' => $account->locked_until?->toIso8601String(),
            'authenticator' => $account->totp_confirmed_at !== null,
            'recentLockouts' => $lockouts,
            'tokens' => $tokens,
            'sessions' => $sessions->forAccount($account),
        ]);
    }

    public function firstAdmin(Request $request): Response
    {
        Validator::make($request->only(['confirmation', 'name', 'username', 'temporaryPassword']), [
            'confirmation' => ['required', 'string', 'in:CREATE FIRST ADMIN'],
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50'],
            'temporaryPassword' => ['required', 'string', 'min:8', 'max:255'],
        ])->validate();

        $this->activity->record('create-first-admin', 'started', target: AuditTarget::User);
        try {
            $this->users->createDeveloperFirstAdmin(
                $request->string('name')->value(),
                $request->string('username')->value(),
                $request->string('temporaryPassword')->value(),
            );
        } catch (\Throwable $error) {
            $this->activity->record('create-first-admin', 'failed', target: AuditTarget::User);
            throw $error;
        }
        $this->activity->record('create-first-admin', 'completed', target: AuditTarget::User);

        return response()->noContent();
    }

    public function change(Request $request, int $id, string $operation, LoginLockout $lockout): Response
    {
        abort_unless(isset(self::CONFIRMATIONS[$operation]), 404);
        Validator::make($request->only(['confirmation', 'temporaryPassword']), [
            'confirmation' => ['required', 'string', 'in:'.self::CONFIRMATIONS[$operation].$id],
            'temporaryPassword' => $operation === 'reset-password' ? ['required', 'string', 'max:255'] : ['prohibited'],
        ])->validate();

        $this->activity->record($operation, 'started', target: AuditTarget::User, targetId: (string) $id);
        try {
            DB::transaction(function () use ($request, $id, $operation, $lockout): void {
                if (in_array($operation, ['enable', 'disable'], true)) {
                    // Hold the set of active administrators stable through the existing last-Admin check.
                    User::query()->where('role', 'admin')->whereNull('deactivated_at')->orderBy('id')->lockForUpdate()->get(['id']);
                }
                if (in_array($operation, ['disable', 'reset-password', 'reset-authenticator'], true)) {
                    $this->readers->requireAnotherReadyReader($id);
                }
                $account = User::query()->lockForUpdate()->findOrFail($id);
                match ($operation) {
                    'unlock' => $this->unlock($account, $lockout),
                    'reset-password' => $this->users->resetPassword($id, $request->string('temporaryPassword')->value(), null),
                    'reset-authenticator' => $this->resetAuthenticator($account),
                    'disable' => $this->users->setActive($id, false, null),
                    'enable' => $this->users->setActive($id, true, null),
                    'force-sign-out' => $this->auditChange($account, 'Signed out account sessions'),
                };
                if (in_array($operation, ['disable', 'reset-password', 'reset-authenticator', 'force-sign-out'], true)) {
                    $this->revokeSessions($account);
                }
            });
        } catch (\Throwable $error) {
            $this->activity->record($operation, 'failed', target: AuditTarget::User, targetId: (string) $id);
            throw $error;
        }
        $this->activity->record($operation, 'completed', target: AuditTarget::User, targetId: (string) $id);

        return response()->noContent();
    }

    private function unlock(User $account, LoginLockout $lockout): void
    {
        $lockout->clear($account->username, $account);
        $this->auditChange($account, 'Unlocked account');
    }

    private function resetAuthenticator(User $account): void
    {
        DB::table('recovery_codes')->where('user_id', $account->id)->delete();
        $account->forceFill(['totp_secret' => null, 'totp_confirmed_at' => null, 'last_totp_step' => null, 'requires_authenticator_setup' => true])->save();
        $this->auditChange($account, 'Reset authenticator');
    }

    private function auditChange(User $account, string $summary): void
    {
        $this->audit->record(new AuditEvent(
            actorId: null,
            actorRole: null,
            action: AuditAction::Update,
            targetType: AuditTarget::User,
            targetId: (string) $account->id,
            targetLabel: null,
            at: CarbonImmutable::now(),
            summary: $summary,
            developerActor: true,
        ));
    }

    private function revokeSessions(User $account): void
    {
        $account->increment('session_revocation_version');
        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')->where('tokenable_type', $account->getMorphClass())->where('tokenable_id', $account->id)->delete();
        }
    }
}
