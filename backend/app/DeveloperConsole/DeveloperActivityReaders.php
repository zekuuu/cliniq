<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\UserManagement\Models\User;
use App\Shared\Http\BusinessRuleViolation;

final class DeveloperActivityReaders
{
    /** @return list<int> */
    public function ids(): array
    {
        $ids = explode(',', DeveloperDeploymentSettings::readerIds());
        $parsed = [];
        foreach ($ids as $id) {
            $id = filter_var(trim($id), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || in_array($id, $parsed, true)) {
                return [];
            }
            $parsed[] = $id;
        }

        return count($parsed) <= 2 ? $parsed : [];
    }

    public function allows(User $account): bool
    {
        return $account->deactivated_at === null && in_array($account->id, $this->ids(), true);
    }

    /** Call in the same transaction as the account change. */
    public function requireAnotherReadyReader(int $affected): void
    {
        $ids = $this->ids();
        if (! in_array($affected, $ids, true)) {
            return;
        }

        $readers = User::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        $ready = $readers->contains(fn (User $reader): bool => $reader->id !== $affected && self::ready($reader));
        if (! $ready) {
            throw new BusinessRuleViolation('developer_activity_requires_reader', 'Another designated Developer activity reader must be ready before this change.');
        }
    }

    public static function ready(User $user): bool
    {
        return $user->deactivated_at === null && $user->totp_confirmed_at !== null && ! $user->must_change_password
            && ! $user->requires_authenticator_setup && ($user->locked_until === null || $user->locked_until->isPast());
    }
}
