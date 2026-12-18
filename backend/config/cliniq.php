<?php

declare(strict_types=1);

return [

    /*
    | The session ends this many days after sign-in, however active the user
    | is, for both roles (ADR-015, ADR-057).
    */
    'session_days' => 7,

    /* Wrong passwords before an account locks (ADR-015). */
    'failed_attempts' => 5,

    /* How long a locked account stays locked (ADR-015, lowered to 5 on Sunday, November 8, 2026). */
    'lock_minutes' => 5,

    /*
    | Each role is signed out after this many idle minutes, 10 to 240 (ADR-048, ADR-078). Defaults
    | until B1 reads `idle_signout_minutes_staff` and `idle_signout_minutes_admin` from `system_settings`.
    */
    'idle_signout_minutes_staff' => (int) env('CLINIQ_IDLE_SIGNOUT_MINUTES_STAFF', 60),
    'idle_signout_minutes_admin' => (int) env('CLINIQ_IDLE_SIGNOUT_MINUTES_ADMIN', 30),

    /* Digits in a Learner Reference Number (ADR-028). */
    'lrn_length' => 12,

    /*
    | Where the monthly holiday sync reads nationwide Philippine holidays, in the format of the bundled
    | `holidays-ph.json` (ADR-020; Zean, November 13, 2026). Empty turns the sync off: each run is then
    | recorded as failed and the calendar keeps its last good list. Account renamed to zekuuu (November 16, 2026).
    */
    'holiday_source_url' => (string) env('CLINIQ_HOLIDAY_SOURCE_URL', 'https://raw.githubusercontent.com/zekuuu/cliniq/main/frontend/src/lib/mock-db/holidays-ph.json'),

    /* The mysqldump that backups run (ADR-052, ADR-079); XAMPP's by default. */
    'mysqldump_path' => (string) env('CLINIQ_MYSQLDUMP_PATH', 'C:\\xampp\\mysql\\bin\\mysqldump.exe'),

    /* The MariaDB client used for command-line restores; XAMPP's by default. */
    'mysql_path' => (string) env('CLINIQ_MYSQL_PATH', 'C:\\xampp\\mysql\\bin\\mysql.exe'),

    /* The php.exe that runs the backup at sign-out under Apache (SignOutBackup); XAMPP's by default. */
    'php_path' => (string) env('CLINIQ_PHP_PATH', 'C:\\xampp\\php\\php.exe'),

    'enforce_windows_backup_permissions' => (bool) env('CLINIQ_ENFORCE_WINDOWS_BACKUP_PERMISSIONS', false),

    'developer_operator_sid' => (string) env('CLINIQ_DEVELOPER_OPERATOR_SID', ''),

    'developer_apache_sid' => (string) env('CLINIQ_DEVELOPER_APACHE_SID', ''),

    'developer_activity_readers' => (string) env('CLINIQ_DEVELOPER_ACTIVITY_READERS', ''),

    'windows_backup_trusted_sids' => (string) env('CLINIQ_WINDOWS_BACKUP_TRUSTED_SIDS', ''),

];
