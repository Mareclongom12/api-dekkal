<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EvenementController;
use App\Http\Controllers\BilletController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\OrganisateurController;
use App\Http\Controllers\BilletPdfController;

// Routes publiques
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/evenements', [EvenementController::class, 'index']);
Route::get('/evenements/{evenement}', [EvenementController::class, 'show']);

Route::get('/categories', [CategorieController::class, 'index']);
Route::get('/categories/{categorie}', [CategorieController::class, 'show']);

// Routes protégées
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::post('/evenements', [EvenementController::class, 'store']);
    Route::put('/evenements/{evenement}', [EvenementController::class, 'update']);
    Route::delete('/evenements/{evenement}', [EvenementController::class, 'destroy']);

    Route::post('/categories', [CategorieController::class, 'store']);
    Route::put('/categories/{categorie}', [CategorieController::class, 'update']);
    Route::delete('/categories/{categorie}', [CategorieController::class, 'destroy']);

    Route::get('/billets', [BilletController::class, 'index']);
    Route::post('/billets', [BilletController::class, 'store']);
    Route::post('/billets/scanner', [BilletController::class, 'scanner']);
    Route::post('/billets/{billet}/payer', [PaiementController::class, 'payer']);
    Route::get('/billets/{billet}/pdf', [BilletPdfController::class, 'telecharger']);
    Route::get('/billets/{billet}', [BilletController::class, 'show']);
    Route::delete('/billets/{billet}', [BilletController::class, 'destroy']);

    // Espace organisateur
    Route::get('/organisateur/statistiques', [OrganisateurController::class, 'statistiques']);
    Route::get('/organisateur/evenements/{evenement}/participants', [OrganisateurController::class, 'participants']);
    Route::get('/evenements/{evenement}/places', [BilletController::class, 'places']);
});
