<?php

declare(strict_types=1);

namespace App\Modules\BackupVerification\Controllers;

use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditEvent;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\Auth\ClinicUser;
use App\Shared\Settings\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * `GET`/`PUT /api/settings/backup` (ADR-099): the daily backup time and whether a sign-out backs
 * up. Both roles change them, as both run backups (ADR-037). Any time is allowed; a time when the
 * clinic PC is off becomes a catch-up when it starts (ADR-098).
 */
final class BackupSettingsController
{
    private const FIELDS = ['time' => 'backup time', 'signOutBackup' => 'sign-out backup'];

    public function __construct(private readonly SettingsService $settings) {}

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->current()]);
    }

    public function update(Request $request, AuditLogger $audit): JsonResponse
    {
        Validator::make($request->all(), [
            'time' => ['required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'signOutBackup' => ['required', 'boolean'],
        ], ['time.regex' => 'Enter a time such as 16:00.'])->validate();
        $next = ['time' => $request->string('time')->value(), 'signOutBackup' => $request->boolean('signOutBackup')];
        $before = $this->current();
        $changed = array_keys(array_filter($next, fn (string|bool $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));
        if ($changed !== []) {
            $user = $request->user();
            $authId = Auth::id();
            $userId = is_int($authId) ? $authId : null;
            $this->settings->save(['backup_time' => $next['time'], 'sign_out_backup' => $next['signOutBackup'] ? 'true' : 'false'], $userId);
            $audit->record(new AuditEvent(
                actorId: $userId === null ? null : (string) $userId,
                actorRole: $user instanceof ClinicUser ? $user->clinicRole() : 'system',
                action: AuditAction::Update,
                targetType: null,
                targetId: null,
                targetLabel: 'settings/backup',
                at: CarbonImmutable::now(),
                summary: 'Updated '.implode(' and ', array_map(fn (string $field): string => self::FIELDS[$field], $changed)),
            ));
        }

        return response()->json(['data' => $this->current()]);
    }

    /** @return array{time: string, signOutBackup: bool} */
    private function current(): array
    {
        return ['time' => $this->settings->string('backup_time'), 'signOutBackup' => $this->settings->bool('sign_out_backup')];
    }
}
