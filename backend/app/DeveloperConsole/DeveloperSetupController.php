<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\BackupSchedule;
use App\Shared\AuditLog\AuditAction;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class DeveloperSetupController
{
    public function __construct(private DeveloperAudit $audit) {}

    /**
     * Each check stands alone: one that cannot be read (null) never hides the others, so an older
     * database that still needs a migration reports exactly that instead of "nothing is set up".
     */
    public function __invoke(BackupKeys $keys, BackupSchedule $schedule, Migrator $migrator): JsonResponse
    {
        $this->audit->record('first-install', 'viewed', AuditAction::View);
        $connected = self::check(static function (): bool {
            DB::connection()->getPdo();

            return true;
        }) ?? false;
        $pending = $connected ? self::check(static fn (): int => count(DeveloperOperationsController::pending($migrator))) : null;

        return response()->json([
            'phpCli' => is_file(config()->string('cliniq.php_path')),
            'sodium' => extension_loaded('sodium'),
            'zip' => extension_loaded('zip'),
            'connected' => $connected,
            'pendingMigrations' => $pending,
            'admin' => $connected ? self::check(static fn (): bool => DB::table('users')->where('role', 'admin')->exists()) : null,
            'location' => $connected ? self::check(static fn (): bool => DB::table('backup_locations')->where('enabled', true)->exists()) : null,
            'backup' => $connected ? self::check(static fn (): bool => DB::table('backup_logs')->where('status', 'ok')->where('encrypted', true)->exists()) : null,
            'scheduler' => $connected ? self::check(static fn (): bool => $schedule->summary()['schedulerRunning']) : null,
            'backupKey' => $keys->isInstalled(),
        ]);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $read
     * @return T|null
     */
    private static function check(callable $read): mixed
    {
        try {
            return $read();
        } catch (Throwable) {
            return null;
        }
    }
}
