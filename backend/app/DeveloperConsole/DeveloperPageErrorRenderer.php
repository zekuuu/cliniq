<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * When the developer opens a console address in the browser and it fails, show a page, not JSON.
 * A missing or ended session goes back to sign-in. The console's own requests keep their JSON errors.
 */
final class DeveloperPageErrorRenderer
{
    public function __invoke(Throwable $e, Request $request): RedirectResponse|Response|null
    {
        if (! $request->is('cliniq-dev', 'cliniq-dev/*') || $request->headers->get('Sec-Fetch-Mode') !== 'navigate') {
            return null;
        }
        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
        if ($status === 401) {
            return redirect('/cliniq-dev?signin=required');
        }
        [$title, $message] = match ($status) {
            404 => ['This page isn’t available', 'The Developer Console opens only on the clinic PC itself, at http://localhost/cliniq-dev, after it has been set up with cliniq:dev-setup.'],
            403 => ['Not allowed right now', 'End View as before making a change, then try again.'],
            default => ['Something went wrong', 'The console could not open this page. Go back to sign-in and try again.'],
        };

        return response()->view('developer-error', ['title' => $title, 'message' => $message], $status)
            ->header('Cache-Control', 'no-store');
    }
}
