<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\BackupSchedule;
use App\Shared\AuditLog\AuditAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;

final readonly class DeveloperSetupController
{
    public function __construct(private DeveloperAudit $audit) {}

    public function __invoke(BackupKeys $keys, BackupSchedule $schedule): JsonResponse
    {
        $this->audit->record('first-install', 'viewed', AuditAction::View);
        $database = ['connected' => false, 'admin' => false, 'location' => false, 'backup' => false, 'scheduler' => false];
        try {
            $database = [
                'connected' => true,
                'admin' => DB::table('users')->where('role', 'admin')->exists(),
                'location' => DB::table('backup_locations')->where('enabled', true)->exists(),
                'backup' => DB::table('backup_logs')->where('status', 'ok')->where('encrypted', true)->exists(),
                'scheduler' => $schedule->summary()['schedulerRunning'],
            ];
        } catch (PDOException) {
            // PHP and key checks remain available before the first database migration.
        }

        return response()->json($database + [
            'phpCli' => is_file(config()->string('cliniq.php_path')),
            'sodium' => extension_loaded('sodium'),
            'zip' => extension_loaded('zip'),
            'backupKey' => $keys->isInstalled(),
        ]);
    }
}
