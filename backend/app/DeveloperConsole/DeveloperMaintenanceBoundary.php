<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;

/** Keeps the console's session and status reachable while clinic database writes are paused. */
final class DeveloperMaintenanceBoundary extends PreventRequestsDuringMaintenance
{
    public function handle($request, Closure $next): mixed
    {
        if ($this->app->maintenanceMode()->active()
            && preg_match('/\Acliniq-dev\/(?:session|sign-out|status|view-as|sessions(?:\/[a-f0-9]{64})?|restore\/jobs(?:\/[a-f0-9]{32})?|ui(?:\/assets\/[a-zA-Z0-9][a-zA-Z0-9._-]+)?)\z/', $request->path()) === 1
            && ($request->path() !== 'cliniq-dev/restore/jobs' || $request->isMethod('GET'))
            && DeveloperLocalRequest::allows($request)) {
            $installation = app(DeveloperInstallation::class);
            $token = $request->cookie(DeveloperAuthenticationController::COOKIE);
            if (is_string($token) && $installation->ready()
                && $installation->sessions($installation->identity())->check($token, now()->getTimestamp()) !== null) {
                return $next($request);
            }
        }

        return parent::handle($request, $next);
    }
}
