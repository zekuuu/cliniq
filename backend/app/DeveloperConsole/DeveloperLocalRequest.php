<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** Restricts the developer surface to a direct, same-origin browser on the clinic PC. */
final class DeveloperLocalRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $installation = app(DeveloperInstallation::class);
        if (! self::allows($request)) {
            if ($installation->ready() && $request->is('cliniq-dev/sign-in')) {
                try {
                    $installation->activity()->append('sign-in', 'rejected-local-boundary');
                } catch (\Throwable) {
                    Log::warning('Could not record a rejected developer sign-in.');
                }
            }
            abort(404);
        }
        abort_unless($installation->ready(), 404);
        $token = $request->cookie(DeveloperAuthenticationController::COOKIE);
        if (! $request->isMethodSafe() && is_string($token)
            && ! in_array($request->path(), ['cliniq-dev/view-as/end', 'cliniq-dev/sign-out'], true)
            && $installation->sessions($installation->identity())->viewAs($token, now()->getTimestamp()) !== null) {
            abort(403, 'End View as before making a change.');
        }

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    public static function allows(Request $request): bool
    {
        $peer = $request->server->get('REMOTE_ADDR');
        $authority = $request->headers->get('Host', '');
        if (! in_array($peer, ['127.0.0.1', '::1'], true)
            || $authority === null
            || preg_match('/\Alocalhost(?::[1-9][0-9]{0,4})?\z/', $authority) !== 1) {
            return false;
        }

        foreach ($request->headers->keys() as $header) {
            if (str_starts_with($header, 'x-forwarded-') || in_array($header, ['forwarded', 'via', 'x-real-ip'], true)) {
                return false;
            }
        }

        $site = $request->headers->get('Sec-Fetch-Site');
        if ($site !== null && ! in_array($site, ['same-origin', 'none'], true)) {
            return false;
        }

        $origin = $request->headers->get('Origin');
        if ($origin === null) {
            return $request->isMethod('GET') || $request->isMethod('HEAD');
        }

        return $origin === $request->getScheme().'://'.$authority;
    }
}
