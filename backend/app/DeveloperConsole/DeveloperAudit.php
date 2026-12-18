<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditEvent;
use App\Shared\AuditLog\AuditLogger;
use App\Shared\AuditLog\AuditTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use PDOException;

final readonly class DeveloperAudit
{
    public function __construct(private DeveloperInstallation $installation, private AuditLogger $database) {}

    public function record(
        string $operation,
        string $outcome,
        ?AuditAction $action = null,
        ?AuditTarget $target = null,
        ?string $targetId = null,
    ): void {
        $this->installation->activity()->append($operation, $outcome, $target?->value, $targetId);
        if ($action === null || app()->isDownForMaintenance()) {
            return;
        }

        try {
            $this->database->record(new AuditEvent(
                actorId: null,
                actorRole: null,
                action: $action,
                targetType: $target,
                targetId: $targetId,
                targetLabel: $targetId === null ? 'Developer Console' : null,
                at: CarbonImmutable::now(),
                summary: $operation.' '.$outcome,
                developerActor: true,
            ));
        } catch (PDOException) {
            // The file is authoritative when MariaDB is offline or being restored.
            Log::warning('Could not mirror a developer activity event to MariaDB.');
        }
    }
}
