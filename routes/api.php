<?php

use App\Http\Controllers\Api\SelfCareApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('self-care')
    ->middleware('throttle:60,1')
    ->group(function (): void {
        Route::post('/login', [SelfCareApiController::class, 'login'])
            ->middleware('throttle:20,1');
        Route::get('/account/{subscriber}', [SelfCareApiController::class, 'account']);
        Route::get('/traffic/{subscriber}', [SelfCareApiController::class, 'traffic']);
    });
