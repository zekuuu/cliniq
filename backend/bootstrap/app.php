<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperMaintenanceBoundary;
use App\DeveloperConsole\DeveloperPageErrorRenderer;
use App\DeveloperConsole\DeveloperReadersCommand;
use App\DeveloperConsole\DeveloperRestoreWorkerCommand;
use App\DeveloperConsole\DeveloperSetupCommand;
use App\DeveloperConsole\GenerateDeveloperKeyCommand;
use App\DeveloperConsole\InstallDeveloperKeyCommand;
use App\Modules\BackupVerification\Commands\RestoreBackupCommand;
use App\Modules\BackupVerification\Commands\SecurityCheckCommand;
use App\Shared\Database\DatabaseSetupCommand;
use App\Shared\Http\ApiError;
use App\Shared\Http\ApiExceptionRenderer;
use App\Shared\Http\BusinessRuleViolation;
use App\Shared\Http\Middleware\DropForeignCorsHeaders;
use App\Shared\Http\Middleware\EnsureActiveAccount;
use App\Shared\Http\Middleware\EnsureRole;
use App\Shared\Http\Middleware\FixedSessionLifetime;
use App\Shared\Http\Middleware\ForceJson;
use App\Shared\Http\Middleware\IdleSignOut;
use App\Shared\Http\Middleware\RequestId;
use App\Shared\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Support\Env;

// Apache on Windows runs PHP in threads that share one process environment. With putenv, one
// request's shutdown removes the .env values another request is still reading, so that request
// boots as `production` with no APP_KEY or database account and fails (a random 500 or 401).
// $_SERVER and $_ENV are per request, so .env is kept there only.
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withCommands([RestoreBackupCommand::class, SecurityCheckCommand::class, GenerateDeveloperKeyCommand::class, InstallDeveloperKeyCommand::class, DeveloperRestoreWorkerCommand::class, DeveloperSetupCommand::class, DeveloperReadersCommand::class, DatabaseSetupCommand::class])
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        then: static function (): void {
            require __DIR__.'/../routes/developer.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(PreventRequestsDuringMaintenance::class, DeveloperMaintenanceBoundary::class);
        $middleware->prepend([RequestId::class, ForceJson::class, SecurityHeaders::class, DropForeignCorsHeaders::class]);
        $middleware->statefulApi();
        $middleware->throttleApi();
        $middleware->alias([
            'role' => EnsureRole::class,
            'session.idle' => IdleSignOut::class,
            'session.fixed' => FixedSessionLifetime::class,
            'account.active' => EnsureActiveAccount::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([ApiError::class, BusinessRuleViolation::class]);
        $exceptions->render(new DeveloperPageErrorRenderer);
        $exceptions->render(new ApiExceptionRenderer);
    })->create();
