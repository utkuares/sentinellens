<?php

use App\Http\Controllers\Api\V1\EventIngestController;
use App\Http\Middleware\EnsurePayloadWithinLimit;
use App\Http\Middleware\ResolveProjectFromKey;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/events', EventIngestController::class)
        ->middleware([EnsurePayloadWithinLimit::class, ResolveProjectFromKey::class])
        ->name('events.store');
});
