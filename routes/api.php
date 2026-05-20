<?php

use Illuminate\Support\Facades\Route;
use GrapesLabs\PinvideoSkud\Http\Controllers\SkudApiController;

Route::prefix('api/skud')->group(function () {
    // Основной endpoint для взаимодействия с контроллерами
    Route::post('/controller/message', [SkudApiController::class, 'handleControllerMessage']);

    // Управление ключами
    Route::post('/keys/write', [SkudApiController::class, 'writeKey']);
    Route::post('/keys/clear', [SkudApiController::class, 'clearKey']);

    Route::get('/controllers', [SkudApiController::class, 'getControllers']);
    Route::get('/controllers/{controllerId}/events', [SkudApiController::class, 'getControllerEvents']);
});