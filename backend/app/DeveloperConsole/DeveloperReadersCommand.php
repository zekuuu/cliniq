<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\UserManagement\Models\User;
use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditTarget;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** The school configures independent oversight from its elevated local Windows terminal. */
final class DeveloperReadersCommand extends Command
{
    protected $signature = 'cliniq:dev-readers';

    protected $description = 'Choose the Principal and privacy officer who can review Developer activity';

    public function handle(WindowsDeveloperSetup $windows, DeveloperInstallation $installation, DeveloperAudit $audit): int
    {
        try {
            if (! $this->input->isInteractive() || ! $installation->ready()) {
                throw new RuntimeException('Complete Developer Console setup first, then run this command interactively.');
            }
            $windows->requireElevated();
            if (config()->string('cliniq.developer_activity_readers') !== '') {
                throw new RuntimeException('Reader accounts are already managed by the school deployment configuration. Ask clinic IT to update those settings.');
            }
            $apache = DeveloperDeploymentSettings::apacheSid();
            if ($apache === '') {
                throw new RuntimeException('The designated Apache Windows account is unavailable.');
            }
            $choices = [];
            $principals = [];
            foreach (User::query()->orderBy('name')->get() as $user) {
                if (DeveloperActivityReaders::ready($user)) {
                    $label = $user->name.' ('.$user->username.', account '.$user->id.')';
                    $choices[$label] = $user->id;
                    if ($user->role === 'admin') {
                        $principals[$label] = $user->id;
                    }
                }
            }
            if (count($choices) < 2 || $principals === []) {
                throw new RuntimeException('Create two separate reader accounts, let each change their temporary password and enroll an authenticator, then run this command again.');
            }
            $principal = $this->choice('Choose the Principal’s account', array_keys($principals));
            if (! is_string($principal) || ! isset($principals[$principal])) {
                throw new RuntimeException('Choose a ready Principal account.');
            }
            $remaining = array_diff_key($choices, [$principal => true]);
            $privacy = $this->choice('Choose the privacy officer’s account', array_keys($remaining));
            if (! is_string($privacy) || ! isset($remaining[$privacy])) {
                throw new RuntimeException('Choose two different ready reader accounts.');
            }
            $ids = [$choices[$principal], $remaining[$privacy]];
            if ($this->ask('Type SET ACTIVITY READERS to confirm') !== 'SET ACTIVITY READERS') {
                throw new RuntimeException('Reader setup cancelled.');
            }
            $path = DeveloperDeploymentSettings::readersPath();
            $windows->prepareDirectory(dirname($path), null, $apache);
            $lock = @fopen($path.'.lock', 'c+b');
            if ($lock === false) {
                throw new RuntimeException('Could not open the protected reader settings.');
            }
            try {
                if (! flock($lock, LOCK_EX | LOCK_NB)) {
                    throw new RuntimeException('Reader setup is already running. Try again shortly.');
                }
                if (is_link($path)) {
                    throw new RuntimeException('The reader settings must be a protected regular file.');
                }
                DB::transaction(function () use ($ids, $path, $audit): void {
                    $users = User::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                    if ($users->count() !== 2 || $users->contains(fn (User $user): bool => ! DeveloperActivityReaders::ready($user))) {
                        throw new RuntimeException('A selected reader is no longer ready. Run setup again.');
                    }
                    $audit->record('configure-activity-readers', 'started', AuditAction::Update, AuditTarget::User);
                    $pending = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
                    try {
                        DeveloperInstallation::writeNew($pending, json_encode(['readerIds' => implode(',', $ids)], JSON_THROW_ON_ERROR));
                        if (! @rename($pending, $path)) {
                            throw new RuntimeException('Could not save the school’s reader settings.');
                        }
                    } finally {
                        if (is_file($pending)) {
                            @unlink($pending);
                        }
                    }
                    foreach ($ids as $id) {
                        $audit->record('configure-activity-readers', 'completed', AuditAction::Update, AuditTarget::User, (string) $id);
                    }
                });
            } finally {
                fclose($lock);
            }
            $this->info('Developer activity readers configured. They can open Audit Log after authenticating.');

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
