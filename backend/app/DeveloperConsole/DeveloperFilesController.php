<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Shared\AuditLog\AuditAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A read-only folder browser for the console's path pickers. A browser never tells a page the real
 * path of a chosen file, so the console asks this PC instead. It lists names only, never file
 * contents, and shows files only of the kind being picked (encrypted backups or key files).
 */
final readonly class DeveloperFilesController
{
    private const KINDS = ['folder' => null, 'archive' => '.zip.enc', 'key' => '.key'];

    private const HIDDEN = ['$recycle.bin', 'system volume information', 'recovery', 'config.msi'];

    private const LIMIT = 500;

    public function __construct(private DeveloperAudit $audit) {}

    public function __invoke(Request $request): JsonResponse
    {
        $kind = $request->string('kind')->toString();
        abort_unless(array_key_exists($kind, self::KINDS), 422, 'Choose what to browse for.');
        $path = trim($request->string('path')->toString());
        $this->audit->record('browse-folders', 'viewed', AuditAction::View);

        if ($path === '') {
            return response()->json(['path' => null, 'parent' => null, 'entries' => self::drives()]);
        }

        $real = self::folder($path);
        abort_if($real === null, 404, 'That folder is not available. Choose another one.');
        $suffix = self::KINDS[$kind];
        $entries = [];
        foreach (scandir($real) ?: [] as $name) {
            if ($name === '.' || $name === '..' || in_array(strtolower($name), self::HIDDEN, true)) {
                continue;
            }
            $full = rtrim($real, '\\/').DIRECTORY_SEPARATOR.$name;
            if (is_link($full)) {
                continue;
            }
            if (is_dir($full)) {
                $entries[] = ['name' => $name, 'path' => $full, 'type' => 'folder'];
            } elseif ($suffix !== null && str_ends_with(strtolower($name), $suffix) && is_file($full)) {
                $entries[] = ['name' => $name, 'path' => $full, 'type' => 'file', 'size' => filesize($full) ?: 0];
            }
            if (count($entries) >= self::LIMIT) {
                break;
            }
        }
        usort($entries, static fn (array $a, array $b): int => [$a['type'] === 'file', strtolower($a['name'])] <=> [$b['type'] === 'file', strtolower($b['name'])]);
        $parent = dirname($real);

        return response()->json([
            'path' => $real,
            'parent' => $parent === $real ? null : $parent,
            'entries' => $entries,
            'truncated' => count($entries) >= self::LIMIT,
        ]);
    }

    /** A local folder by its real path, or null when it is missing, relative or reached through a link. */
    private static function folder(string $path): ?string
    {
        $windows = PHP_OS_FAMILY === 'Windows';
        $absolute = $windows ? preg_match('/\A[A-Za-z]:[\\\\\/]/', $path) === 1 : str_starts_with($path, '/');
        if (! $absolute || str_contains($path, "\0") || preg_match('#(^|[\\\\/])\.\.([\\\\/]|$)#', $path) === 1) {
            return null;
        }
        $real = realpath($path);

        return $real !== false && is_dir($real) ? $real : null;
    }

    /** @return list<array{name: string, path: string, type: string}> */
    private static function drives(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [['name' => '/', 'path' => '/', 'type' => 'drive']];
        }
        $drives = [];
        foreach (range('A', 'Z') as $letter) {
            if (is_dir($letter.':\\')) {
                $drives[] = ['name' => $letter.':', 'path' => $letter.':\\', 'type' => 'drive'];
            }
        }

        return $drives;
    }
}
