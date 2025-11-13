<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QueryController;
use App\Http\Controllers\FacebookConnectorController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/query', [QueryController::class, 'handleQuery']);
    Route::post('/logout', function (Request $request) {
        $request->user()->tokens()->delete();
        return response()->json(['message' => 'Logged out']);
    });
    // Facebook connector endpoints (protected)
    Route::get('/connect/facebook/redirect', [FacebookConnectorController::class, 'redirect'])->name('fb.redirect');
    Route::get('/connect/facebook/callback', [FacebookConnectorController::class, 'callback'])->name('fb.callback');
    Route::post('/connect/facebook/test', [FacebookConnectorController::class, 'testConnection']);
});

Route::get('/ping', function () {
    return ['status' => 'UYSYS Intelligent Analytics API running'];
});
