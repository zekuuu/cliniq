<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class DeveloperSessionRequired
{
    public function __construct(private DeveloperInstallation $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(DeveloperAuthenticationController::COOKIE);
        abort_unless(is_string($token), 401);
        $session = $this->installation->sessions($this->installation->identity())->check($token, now()->getTimestamp());
        abort_if($session === null, 401);

        /** @var Response $response */
        $response = $next($request);

        return $response;
    }
}
