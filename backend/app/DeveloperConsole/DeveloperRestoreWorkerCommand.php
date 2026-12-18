<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\BackupVerification\Commands\RestoreBackupCommand;
use App\Modules\BackupVerification\Services\BackupArchive;
use App\Modules\BackupVerification\Services\BackupFormatException;
use App\Modules\BackupVerification\Services\BackupKeys;
use App\Modules\BackupVerification\Services\DeveloperRestoreInput;
use App\Modules\BackupVerification\Services\WindowsBackupPermissions;
use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditTarget;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class DeveloperRestoreWorkerCommand extends Command
{
    protected $signature = 'cliniq:developer-restore-worker {job}';

    protected $description = 'Receive one authenticated Developer Console restore request';

    protected $hidden = true;

    public function handle(DeveloperRestoreTransport $transport, DeveloperRestoreArchives $archives, DeveloperAudit $audit, DeveloperInstallation $installation, DeveloperMaintenanceOperations $operations): int
    {
        $job = (string) $this->argument('job');
        if (PHP_OS_FAMILY !== 'Windows' || preg_match('/\A[a-f0-9]{32}\z/', $job) !== 1
            || ($transport->read($job)['state'] ?? null) !== 'starting') {
            return self::FAILURE;
        }

        $claim = $installation->runtimeDirectory().'/restore-'.$job.'.claim';
        $output = new DeveloperRestoreOutput($transport, $job);
        $request = null;
        $incoming = null;
        $action = null;
        $targetId = null;
        try {
            DeveloperInstallation::writeNew($claim, 'claimed');
        } catch (\RuntimeException) {
            return self::FAILURE;
        }
        try {
            $incoming = $transport->receive($job);
            $operation = $incoming['command'] ?? null;
            if (is_string($operation)) {
                $action = $operation;
                $audit->record($operation, 'started');
                $code = $operations->run($operation, $incoming, $output);
                $audit->record($operation, $code === self::SUCCESS ? 'completed' : 'failed', AuditAction::Update);
                $output->complete($code);

                return $code;
            }
            $request = DeveloperRestoreController::validate($incoming);
            unset($incoming);
            $id = $request['backupId'];
            $mode = $request['mode'];
            $action = $mode;
            $targetId = $id === null ? null : (string) $id;
            $audit->record($mode, 'started', target: AuditTarget::Backup, targetId: $targetId);
            $archive = $id === null ? $archives->localPath($request['archivePath']) : $archives->find($id);
            $code = $this->restore($request, $archive, $output);
            $audit->record($mode, $code === self::SUCCESS ? 'completed' : 'failed', AuditAction::Update, AuditTarget::Backup, $targetId);
        } catch (Throwable $error) {
            Log::warning('Developer restore worker could not complete.', ['error_type' => $error::class]);
            $code = self::FAILURE;
            $output->failure($error);
            if ($action !== null) {
                try {
                    $audit->record($action, 'failed', AuditAction::Update, $request === null ? null : AuditTarget::Backup, $targetId);
                } catch (Throwable) {
                    Log::warning('Developer operation failure could not be recorded.');
                }
            }
        } finally {
            if (is_string($request['password'] ?? null)) {
                sodium_memzero($request['password']);
            }
            if (is_string($incoming['password'] ?? null)) {
                sodium_memzero($incoming['password']);
            }
            @unlink($claim);
        }

        $output->complete($code);

        return $code;
    }

    /** @param array{mode: string, keyPath: string, databaseName: string, username: string, password: string, confirmation: string, approvedMigrations: list<string>} $request */
    private function restore(#[\SensitiveParameter] array $request, string $archive, DeveloperRestoreOutput $output): int
    {
        $path = $request['keyPath'];
        if (preg_match('/\A[A-Za-z]:[\\\\\/]/', $path) !== 1 || preg_match('/[:<>"|?*]/', substr($path, 2)) === 1
            || ! is_file($path) || is_link($path)) {
            throw new BackupFormatException('Choose a key file on a local removable drive.');
        }
        $trusted = DeveloperDeploymentSettings::operatorSid().','.DeveloperDeploymentSettings::apacheSid();
        WindowsBackupPermissions::requireRestrictedDirectory(dirname($path), $trusted, removable: true);

        $mode = $request['mode'];
        $confirmation = $request['confirmation'];
        if ($mode !== 'replace') {
            $verb = match ($mode) {
                'key-check' => 'CHECK KEY',
                'drill' => 'DRILL',
                default => 'RESTORE',
            };
            if ($confirmation !== $verb.' '.substr(basename($archive), 0, -8)) {
                throw new BackupFormatException('The restore confirmation did not match.');
            }
        }
        if ($mode === 'key-check') {
            $secret = BackupKeys::readPrivate($path);
            try {
                BackupArchive::checkFirstBlock($archive, $secret);
            } finally {
                sodium_memzero($secret);
            }
            $output->writeln('The backup key check succeeded.');

            return self::SUCCESS;
        }

        $arguments = ['file' => $archive, '--private-key' => $path, '--drill' => $mode === 'drill', '--replace-live' => $mode === 'replace'];
        if ($request['databaseName'] !== '') {
            $arguments['--into'] = $request['databaseName'];
        }
        $input = new DeveloperRestoreInput(
            $request['username'], $request['password'], $confirmation, $request['approvedMigrations'],
        );
        $command = app(RestoreBackupCommand::class);
        $command->setLaravel(app());

        return $command->runFromDeveloper($arguments, $input, $output);
    }
}
