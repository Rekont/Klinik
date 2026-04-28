<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\KlinikController;

Route::prefix('v1')->group(function () {
    // AREA PUBLIK
    Route::post('/pasien/register', [KlinikController::class, 'registerPasien']);
    Route::post('/pasien/login', [KlinikController::class, 'loginPasien']);
    Route::get('/dokter', [KlinikController::class, 'getDokter']);
    Route::get('/jadwal/{dokter_id}', [KlinikController::class, 'getJadwal']);

    // AREA PRIVAT
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/pasien/profil', [KlinikController::class, 'getProfil']);
        Route::post('/pasien/logout', [KlinikController::class, 'logout']);
        Route::post('/antrian/daftar', [KlinikController::class, 'daftarAntrian']);
        Route::get('/antrian/riwayat', [KlinikController::class, 'riwayatAntrian']);
    });
});