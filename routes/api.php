<?php

use App\Http\Controllers\Api\RoutingApiController;
use App\Http\Controllers\McpController;
use App\Http\Middleware\McpAuthenticate;
use App\Http\Middleware\VerifyRoutingApiKey;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(VerifyRoutingApiKey::class)->name('api.v1.')->group(function () {
    Route::get('health', [RoutingApiController::class, 'health'])->name('health');
    Route::post('route', [RoutingApiController::class, 'route'])->middleware('throttle:30,1,routing_api')->name('route');
    Route::post('matrix', [RoutingApiController::class, 'matrix'])->middleware('throttle:30,1,routing_api')->name('matrix');
    Route::post('optimize', [RoutingApiController::class, 'optimize'])->middleware('throttle:30,1,routing_api')->name('optimize');
    Route::post('pdf/html', [RoutingApiController::class, 'pdfFromHtml'])->middleware('throttle:15,1,routing_pdf')->name('pdf.html');
    Route::post('pdf/tour', [RoutingApiController::class, 'pdfFromTour'])->middleware('throttle:15,1,routing_pdf')->name('pdf.tour');
});

/*
|--------------------------------------------------------------------------
| COMPLYN MCP API — token-gated platform control (Phase 0 scaffold).
| Every request is written to mcp_audit_logs by the middleware.
|--------------------------------------------------------------------------
*/

Route::prefix('mcp')->group(function () {
    Route::middleware(McpAuthenticate::class)->group(function () {
        Route::get('health', [McpController::class, 'health']);
        Route::get('blocks', [McpController::class, 'blocks']);
        Route::get('modules', [McpController::class, 'modules']);
        Route::get('schema', [McpController::class, 'schema']);
        Route::get('audit-logs', [McpController::class, 'auditLogs']);
    });

    Route::middleware(McpAuthenticate::class.':content')->group(function () {
        Route::post('modules/{key}/status', [McpController::class, 'setModuleStatus']);
    });

    Route::middleware(McpAuthenticate::class.':full')->group(function () {
        Route::post('artisan', [McpController::class, 'artisan']);
    });
});
