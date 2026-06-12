<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::get('/health', fn() => response()->json(['status' => 'ok', 'service' => 'CloudFirm API']));

    // Auth
    Route::post('/auth/login',    [App\Http\Controllers\Api\AuthController::class, 'login']);
    Route::post('/auth/register', [App\Http\Controllers\Api\AuthController::class, 'register']);

    // Public consumer tracking
    Route::get('/track/{token}',        [App\Http\Controllers\Api\TrackingController::class, 'show']);
    Route::get('/track/{token}/driver', [App\Http\Controllers\Api\LocationController::class, 'liveForTracking']);

    // Public pages (no auth — read published pages by tenant slug)
    Route::get('/site/{tenantSlug}',             [App\Http\Controllers\Api\PageController::class, 'publicShow']);
    Route::get('/site/{tenantSlug}/{slug}',       [App\Http\Controllers\Api\PageController::class, 'publicShow']);

    // Airtable webhook
    Route::post('/airtable/webhook/{tenantSlug}', [App\Http\Controllers\Api\AirtableWebhookController::class, 'receive']);

    // Authenticated + tenant scoped
    Route::middleware(['auth:sanctum', 'tenant'])->group(function () {

        Route::post('/auth/logout', [App\Http\Controllers\Api\AuthController::class, 'logout']);
        Route::get('/auth/me',      [App\Http\Controllers\Api\AuthController::class, 'me']);

        // Driver
        Route::middleware('role:driver,tenant_admin,tenant_manager')->group(function () {
            Route::post('/location/ping',          [App\Http\Controllers\Api\LocationController::class, 'ping']);
            Route::get('/driver/bookings',         [App\Http\Controllers\Api\DriverController::class, 'bookings']);
            Route::get('/driver/routes',           [App\Http\Controllers\Api\DriverController::class, 'routes']);
            Route::post('/driver/staff-hours',     [App\Http\Controllers\Api\StaffHourController::class, 'store']);
            Route::post('/driver/handover/{booking}', [App\Http\Controllers\Api\HandoverController::class, 'store']);
        });

        // Admin & Manager
        Route::middleware('role:tenant_admin,tenant_manager')->group(function () {
            Route::apiResource('/bookings', App\Http\Controllers\Api\BookingController::class);
            Route::post('/bookings/{booking}/tracking', [App\Http\Controllers\Api\BookingController::class, 'addTracking']);
            Route::get('/bookings/{booking}/route',     [App\Http\Controllers\Api\LocationController::class, 'bookingRoute']);
            Route::get('/drivers/live',                 [App\Http\Controllers\Api\LocationController::class, 'activeDrivers']);

            Route::apiResource('/clients',     App\Http\Controllers\Api\ClientController::class);
            Route::apiResource('/warehouses',  App\Http\Controllers\Api\WarehouseController::class);
            Route::apiResource('/vehicles',    App\Http\Controllers\Api\VehicleController::class);
            Route::apiResource('/routes',      App\Http\Controllers\Api\RouteController::class);
            Route::apiResource('/price-zones', App\Http\Controllers\Api\PriceZoneController::class);
            Route::get('/staff-hours',         [App\Http\Controllers\Api\StaffHourController::class, 'index']);

            // Team (staff users)
            Route::apiResource('/users', App\Http\Controllers\Api\UserController::class);

            // Activity log
            Route::get('/activity-logs', [App\Http\Controllers\Api\ActivityLogController::class, 'index']);

            // Pages (website builder)
            Route::get('/pages',         [App\Http\Controllers\Api\PageController::class, 'index']);
            Route::post('/pages',        [App\Http\Controllers\Api\PageController::class, 'store']);
            Route::get('/pages/{id}',    [App\Http\Controllers\Api\PageController::class, 'show']);
            Route::put('/pages/{id}',    [App\Http\Controllers\Api\PageController::class, 'update']);
            Route::delete('/pages/{id}', [App\Http\Controllers\Api\PageController::class, 'destroy']);

            // Site settings
            Route::get('/site-settings',  [App\Http\Controllers\Api\SiteSettingController::class, 'show']);
            Route::put('/site-settings',  [App\Http\Controllers\Api\SiteSettingController::class, 'update']);

            // Airtable management
            Route::prefix('airtable')->group(function () {
                Route::post('/register',             [App\Http\Controllers\Api\AirtableWebhookController::class, 'register']);
                Route::get('/webhooks',              [App\Http\Controllers\Api\AirtableWebhookController::class, 'index']);
                Route::delete('/webhooks/{id}',      [App\Http\Controllers\Api\AirtableWebhookController::class, 'destroy']);
                Route::post('/sync',                 [App\Http\Controllers\Api\AirtableWebhookController::class, 'manualSync']);
            });
        });

        Route::middleware('auth.client')->prefix('client')->group(function () {
            Route::post('/bookings',            [App\Http\Controllers\Api\ClientApiController::class, 'createBooking']);
            Route::get('/bookings',             [App\Http\Controllers\Api\ClientApiController::class, 'listBookings']);
            Route::get('/bookings/{reference}', [App\Http\Controllers\Api\ClientApiController::class, 'getBooking']);
        });
    });
});
