<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CredentialController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\EnvironmentController;

Route::prefix('v1')->group(function () {

    Route::apiResource('clients', ClientController::class);
    Route::apiResource('clients.credentials', CredentialController::class);

    Route::post('credentials/{credential}/reveal', [CredentialController::class, 'reveal'])->middleware('throttle:10,1');

    Route::apiResource('categories', CategoryController::class)->only('index', 'show');
    Route::apiResource('environments', EnvironmentController::class)->only('index');
});