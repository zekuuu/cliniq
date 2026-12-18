<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\BackupSchedule;
use App\Shared\AuditLog\AuditAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;

final readonly class DeveloperStatusController
{
    public function __construct(private DeveloperAudit $audit) {}

    public function __invoke(BackupSchedule $schedule, BackupKeys $keys): JsonResponse
    {
        $this->audit->record('technical-status', 'viewed', AuditAction::View);
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());

        $maintenance = app()->isDownForMaintenance();
        $version = null;
        $backupSchedule = null;
        if (! $maintenance) {
            try {
                $version = DB::connection()->getServerVersion();
                $backupSchedule = $schedule->summary();
            } catch (PDOException) {
                // The console still reports its own status when MariaDB is offline.
            }
        }

        try {
            $key = $keys->installed();
            $backupKey = ['state' => $key === null ? 'missing' : 'installed', 'fingerprint' => $key === null ? null : BackupArchive::fingerprint($key)];
        } catch (BackupFormatException) {
            $backupKey = ['state' => 'invalid', 'fingerprint' => null];
        }

        return response()->json([
            'laravelVersion' => app()->version(),
            'phpVersion' => PHP_VERSION,
            'phpCliPath' => config()->string('cliniq.php_path'),
            'sodium' => extension_loaded('sodium'),
            'zip' => extension_loaded('zip'),
            'databaseVersion' => $version,
            'disk' => ['availableBytes' => $free === false ? null : $free, 'totalBytes' => $total === false ? null : $total],
            'maintenance' => $maintenance,
            'backupSchedule' => $backupSchedule,
            'backupKey' => $backupKey,
        ]);
    }
}
