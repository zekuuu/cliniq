<?php

declare(strict_types=1);

use App\DeveloperConsole\DeveloperAccountsController;
use App\DeveloperConsole\DeveloperAuthenticationController;
use App\DeveloperConsole\DeveloperDiagnosticsController;
use App\DeveloperConsole\DeveloperFilesController;
use App\DeveloperConsole\DeveloperLocalRequest;
use App\DeveloperConsole\DeveloperOperationsController;
use App\DeveloperConsole\DeveloperRestoreController;
use App\DeveloperConsole\DeveloperSessionRequired;
use App\DeveloperConsole\DeveloperSetupController;
use App\DeveloperConsole\DeveloperStatusController;
use App\DeveloperConsole\DeveloperUiController;
use App\DeveloperConsole\DeveloperViewAsController;
use Illuminate\Support\Facades\Route;

Route::prefix('cliniq-dev')->middleware(DeveloperLocalRequest::class)->group(function (): void {
    Route::post('challenge', [DeveloperAuthenticationController::class, 'challenge']);
    Route::get('', [DeveloperUiController::class, 'entry']);
    Route::post('sign-in', [DeveloperAuthenticationController::class, 'login']);
    Route::middleware(DeveloperSessionRequired::class)->group(function (): void {
        Route::match(['GET', 'POST'], 'session', [DeveloperAuthenticationController::class, 'session']);
        Route::post('sign-out', [DeveloperAuthenticationController::class, 'logout']);
        Route::get('sessions', [DeveloperAuthenticationController::class, 'sessions']);
        Route::delete('sessions/{session}', [DeveloperAuthenticationController::class, 'revoke'])->where('session', '[a-f0-9]{64}');
        Route::get('status', DeveloperStatusController::class);
        Route::get('files', DeveloperFilesController::class);
        Route::get('ui', [DeveloperUiController::class, 'console']);
        Route::get('ui/assets/{asset}', [DeveloperUiController::class, 'asset'])->where('asset', '[a-zA-Z0-9][a-zA-Z0-9._-]+');
        Route::get('accounts', [DeveloperAccountsController::class, 'index']);
        Route::get('accounts/{id}/security', [DeveloperAccountsController::class, 'security'])->whereNumber('id');
        Route::get('setup', DeveloperSetupController::class);
        Route::post('accounts/first-admin', [DeveloperAccountsController::class, 'firstAdmin']);
        Route::post('accounts/{id}/{operation}', [DeveloperAccountsController::class, 'change'])
            ->whereNumber('id')->whereIn('operation', ['unlock', 'reset-password', 'reset-authenticator', 'disable', 'enable', 'force-sign-out']);
        Route::post('view-as/start', [DeveloperViewAsController::class, 'start']);
        Route::get('view-as', [DeveloperViewAsController::class, 'state']);
        Route::post('view-as/end', [DeveloperViewAsController::class, 'end']);
        Route::get('view-as/{resource}/{id?}', [DeveloperViewAsController::class, 'read'])
            ->whereIn('resource', ['students', 'visits', 'incidents', 'letters', 'student-letters'])->whereNumber('id');
        Route::get('restore/archives', [DeveloperRestoreController::class, 'index']);
        Route::get('restore/previous', [DeveloperRestoreController::class, 'previous']);
        Route::get('restore/locations', [DeveloperRestoreController::class, 'locations']);
        Route::post('restore/locations', [DeveloperRestoreController::class, 'addLocation']);
        Route::put('restore/locations/{id}', [DeveloperRestoreController::class, 'setLocation'])->whereNumber('id');
        Route::post('restore/jobs', [DeveloperRestoreController::class, 'start']);
        Route::get('restore/jobs', [DeveloperRestoreController::class, 'jobs']);
        Route::get('restore/jobs/{job}', [DeveloperRestoreController::class, 'status'])->where('job', '[a-f0-9]{32}');
        Route::get('commands', [DeveloperOperationsController::class, 'index']);
        Route::post('commands/{command}', [DeveloperOperationsController::class, 'run'])->whereIn('command', array_keys(DeveloperOperationsController::PHRASES));
        Route::get('diagnostics', [DeveloperDiagnosticsController::class, 'index']);
        Route::get('diagnostics/schema/{table}', [DeveloperDiagnosticsController::class, 'table'])->where('table', '[a-zA-Z0-9_]+');
        Route::get('diagnostics/bundle', [DeveloperDiagnosticsController::class, 'bundle']);
        Route::get('diagnostics/self-check', [DeveloperDiagnosticsController::class, 'selfCheck']);
        Route::put('diagnostics/flags/test-toasts', [DeveloperDiagnosticsController::class, 'flag']);
    });
});
