<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Shared\AuditLog\AuditAction;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final readonly class DeveloperOperationsController
{
    /** What each command is called in the console's job list. */
    private const LABELS = [
        'backup-now' => 'Back up now',
        'sync-holidays' => 'Sync holidays',
        'close-missed-follow-ups' => 'Close missed follow-ups',
        'clear-compiled-caches' => 'Clear compiled caches',
        'apply-migrations' => 'Apply database updates',
        'setup-backup-key' => 'Set up backup key',
        'rotate-backup-key' => 'Rotate backup key',
        'check-backup-readiness' => 'Check backup readiness',
        'install-scheduler' => 'Install the Windows scheduler',
    ];

    public const PHRASES = [
        'backup-now' => 'BACK UP CLINIC',
        'sync-holidays' => 'SYNC HOLIDAYS',
        'close-missed-follow-ups' => 'CLOSE MISSED FOLLOW-UPS',
        'clear-compiled-caches' => 'CLEAR COMPILED CACHES',
        'apply-migrations' => 'MIGRATE DATABASE',
        'setup-backup-key' => 'SET UP BACKUP KEY',
        'rotate-backup-key' => 'ROTATE BACKUP KEY',
        'check-backup-readiness' => 'CHECK BACKUP READINESS',
        'install-scheduler' => 'INSTALL SCHEDULER',
    ];

    public function __construct(private DeveloperRestoreTransport $worker, private DeveloperAudit $audit) {}

    public function index(Migrator $migrator): JsonResponse
    {
        $this->audit->record('maintenance-commands', 'viewed', AuditAction::View);

        return response()->json(['commands' => self::PHRASES, 'pendingMigrations' => self::pending($migrator)]);
    }

    public function run(Request $request, string $command): JsonResponse
    {
        abort_unless(isset(self::PHRASES[$command]), 404);
        $migration = $command === 'apply-migrations';
        Validator::make($request->only(['confirmation', 'keyPath', 'approvedMigrations', 'username', 'password', 'account']), [
            'confirmation' => ['required', 'string', 'in:'.self::PHRASES[$command]],
            'keyPath' => in_array($command, ['setup-backup-key', 'rotate-backup-key'], true) ? ['required', 'string', 'max:240'] : ['prohibited'],
            'approvedMigrations' => $migration ? ['present', 'array', 'list', 'max:150'] : ['prohibited'],
            'approvedMigrations.*' => ['string', 'max:150', 'regex:/\A\d{4}_\d{2}_\d{2}_[a-z0-9_]+\z/'],
            'username' => $migration ? ['required', 'string', 'max:64'] : ['prohibited'],
            'password' => $migration ? ['required', 'string', 'max:255'] : ['prohibited'],
            // ADR-109: optional DOMAIN\name; empty means the person signed in at the clinic PC's screen.
            'account' => $command === 'install-scheduler'
                ? ['nullable', 'string', 'max:121', 'regex:#\A[^\\\\/:*?"<>|@\x00-\x1f]{1,60}\\\\[^\\\\/:*?"<>|@\x00-\x1f]{1,60}\z#']
                : ['prohibited'],
        ])->validate();

        $this->audit->record($command, 'queued');
        $id = $this->worker->submit([
            'command' => $command,
            'confirmation' => self::PHRASES[$command],
            'keyPath' => $request->string('keyPath')->value(),
            'approvedMigrations' => $request->array('approvedMigrations'),
            'username' => $request->string('username')->value(),
            'password' => $request->string('password')->value(),
            'account' => $request->string('account')->trim()->value(),
        ], self::LABELS[$command]);

        return response()->json(['job' => $id], 202);
    }

    /** @return list<string> */
    public static function pending(Migrator $migrator): array
    {
        $known = array_keys($migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]));
        $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];

        return array_values(array_diff($known, $ran));
    }
}
