<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class DeveloperUiController
{
    public function entry(): Response
    {
        $nonce = base64_encode(random_bytes(24));

        return response()->view('developer-login', ['nonce' => $nonce])->header('Content-Security-Policy',
            "default-src 'none'; script-src 'nonce-{$nonce}'; style-src 'nonce-{$nonce}'; img-src 'self'; connect-src 'self'; form-action 'none'; frame-ancestors 'none'");
    }

    public function console(): BinaryFileResponse
    {
        $path = storage_path('app/developer-ui/developer.html');
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; object-src 'none'; base-uri 'none'; form-action 'none'",
        ]);
    }

    public function asset(string $asset): BinaryFileResponse
    {
        $root = realpath(storage_path('app/developer-ui/assets'));
        $file = $root === false ? false : realpath($root.DIRECTORY_SEPARATOR.$asset);
        abort_if($root === false || $file === false || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file), 404);
        $type = match (pathinfo($file, PATHINFO_EXTENSION)) {
            'js' => 'text/javascript; charset=UTF-8',
            'css' => 'text/css; charset=UTF-8',
            'woff2' => 'font/woff2',
            default => abort(404),
        };

        return response()->file($file, ['Content-Type' => $type]);
    }
}
