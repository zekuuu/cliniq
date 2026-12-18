<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

/** The protected setup files complement the existing administrator-managed configuration. */
final class DeveloperDeploymentSettings
{
    public static function operatorSid(): string
    {
        return self::sid('developer_operator_sid', 'operatorSid');
    }

    public static function apacheSid(): string
    {
        return self::sid('developer_apache_sid', 'apacheSid');
    }

    public static function readerIds(): string
    {
        $configured = config()->string('cliniq.developer_activity_readers');
        if ($configured !== '') {
            return $configured;
        }
        $value = self::read(self::readersPath())['readerIds'] ?? null;

        return is_string($value) && preg_match('/\A[1-9][0-9]{0,10},[1-9][0-9]{0,10}\z/', $value) === 1 ? $value : '';
    }

    public static function identitySettingsPath(): string
    {
        return storage_path('app/developer-deployment/settings.json');
    }

    public static function readersPath(): string
    {
        return storage_path('app/developer-oversight/readers.json');
    }

    public static function validSid(string $sid): bool
    {
        return preg_match('/\AS-1-\d{1,10}(?:-\d{1,10}){1,15}\z/', $sid) === 1
            && ! in_array($sid, ['S-1-1-0', 'S-1-5-4', 'S-1-5-11', 'S-1-5-32-545', 'S-1-5-32-546'], true);
    }

    private static function sid(string $setting, string $field): string
    {
        $configured = config()->string('cliniq.'.$setting);
        $value = $configured !== '' ? $configured : (self::read(self::identitySettingsPath())[$field] ?? null);

        return is_string($value) && self::validSid($value) ? $value : '';
    }

    /** @return array<mixed> */
    private static function read(string $path): array
    {
        if (! is_file($path) || is_link($path)) {
            return [];
        }
        $contents = @file_get_contents($path, length: 4096);
        $data = is_string($contents) && strlen($contents) < 4096 ? json_decode($contents, true) : null;

        return is_array($data) ? $data : [];
    }
}
