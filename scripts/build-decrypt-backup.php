<?php

declare(strict_types=1);

// Run with --check in tests. A release needs only the generated decrypt-backup.php.
$directory = dirname(__DIR__).'/backend/app/Modules/BackupVerification/Services';
$script = __DIR__.'/decrypt-backup.php';
$marker = '// BEGIN GENERATED PORTABLE BACKUP CLASSES';
$current = str_replace("\r\n", "\n", file_get_contents($script));
$head = strstr($current, $marker, true);
if ($head === false) {
    fwrite(STDERR, 'The portable classes marker is missing.'.PHP_EOL);
    exit(1);
}
$built = $head.$marker."\n";
foreach (['BackupFormatException', 'BackupKeyFile', 'BackupArchive', 'RestoreFiles'] as $name) {
    $source = str_replace("\r\n", "\n", file_get_contents($directory.'/'.$name.'.php'));
    $source = preg_replace('/\A<\?php\s+declare\(strict_types=1\);\s+namespace [^;]+;\s+(?:use [^;]+;\s+)*/', '', $source);
    $built .= "\n".rtrim($source)."\n";
}
if (($argv[1] ?? '') === '--check') {
    exit($current === $built ? 0 : 1);
}
exit(file_put_contents($script, $built) === strlen($built) ? 0 : 1);
