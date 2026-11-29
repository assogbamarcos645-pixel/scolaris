<?php

use App\Http\Controllers\Api\AnneeScolaireController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EtablissementController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware('role:admin')->group(function () {
        Route::apiResource('etablissements', EtablissementController::class);
    });

    Route::middleware('role:admin,directeur')->group(function () {
        Route::apiResource('annees-scolaires', AnneeScolaireController::class)
            ->parameters(['annees-scolaires' => 'annee_scolaire']);
        Route::post('annees-scolaires/{annee_scolaire}/activer', [AnneeScolaireController::class, 'activer']);
        Route::get('annees-scolaires/{annee_scolaire}/periodes', [AnneeScolaireController::class, 'periodes']);
        Route::put('annees-scolaires/{annee_scolaire}/periodes', [AnneeScolaireController::class, 'updatePeriodes']);
    });
});
