<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\TransaksiController;
use App\Http\Controllers\Api\DiskonController;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

Route::post('/register/siswa', [AuthController::class, 'registerSiswa']);
Route::post('/register/stan', [AuthController::class, 'registerStan']);
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // ========================================
    // AUTH
    // ========================================
    Route::post('/logout', [AuthController::class, 'logout']);

    // ========================================
    // PROFILE - SISWA
    // ========================================
    Route::middleware('role:siswa')->prefix('siswa')->group(function () {
        Route::get('/profile', [ProfileController::class, 'siswa']);
        Route::put('/profile', [ProfileController::class, 'updateSiswa']);
        Route::post('/profile/photo', [ProfileController::class, 'uploadFotoProfileSiswa']);
        Route::delete('/profile/photo', [ProfileController::class, 'hapusFotoProfileSiswa']);
        Route::delete('/account', [AuthController::class, 'deleteAccount']);
    });

    // ========================================
    // PROFILE - STAN
    // ========================================
    Route::middleware('role:admin_stan')->prefix('stan')->group(function () {
        Route::get('/profile', [ProfileController::class, 'stan']);
        Route::put('/profile', [ProfileController::class, 'updateStan']);
        Route::post('/profile/photo', [ProfileController::class, 'uploadFotoProfileStan']);
        Route::delete('/profile/photo', [ProfileController::class, 'hapusFotoProfileStan']);
        Route::delete('/account', [AuthController::class, 'deleteAccount']);
    });

    // ========================================
    // MENU - PUBLIC (siswa & stan bisa lihat)
    // ========================================
    Route::get('/menu', [MenuController::class, 'index']);
    Route::get('/menu/{id}', [MenuController::class, 'show']);

    // MENU - CRUD (admin_stan only)
    Route::middleware('role:admin_stan')->group(function () {
        Route::post('/menu', [MenuController::class, 'store']);
        Route::put('/menu/{id}', [MenuController::class, 'update']);
        Route::delete('/menu/{id}', [MenuController::class, 'destroy']);
    });

    // ========================================
    // DISKON - STAN ONLY
    // ========================================
    Route::middleware('role:admin_stan')->prefix('diskon')->group(function () {
        Route::get('/', [DiskonController::class, 'index']);
        Route::post('/', [DiskonController::class, 'store']);
        Route::put('/{id}', [DiskonController::class, 'update']);
        Route::delete('/{id}', [DiskonController::class, 'destroy']);
    });

    // ========================================
    // TRANSAKSI - SISWA
    // ========================================
    Route::middleware('role:siswa')->group(function () {
        Route::post('/transaksi', [TransaksiController::class, 'store']);
        Route::get('/transaksi/user', [TransaksiController::class, 'getByUser']);
    });

    // ========================================
    // TRANSAKSI - STAN
    // ========================================
    Route::middleware('role:admin_stan')->group(function () {
        Route::get('/transaksi', [TransaksiController::class, 'getByStatus']);
        Route::put('/transaksi/{id}/status', [TransaksiController::class, 'updateStatus']);

        // ✅ BARU: REKAP DASHBOARD & DOWNLOAD EXCEL
        Route::get('/rekap/hari-ini', [TransaksiController::class, 'rekapHariIni']);
        Route::get('/rekap/bulan-ini', [TransaksiController::class, 'rekapBulanIni']);
        Route::get('/rekap/export-excel', [TransaksiController::class, 'exportRekapExcel']);
    });

    // ========================================
    // TRANSAKSI - SHARED (siswa & stan)
    // ========================================
    Route::get('/transaksi/available-months', [TransaksiController::class, 'getAvailableMonths']);
    Route::get('/transaksi/{id}', [TransaksiController::class, 'detailOrder']);
});

/*
|--------------------------------------------------------------------------
| 404 FALLBACK
|--------------------------------------------------------------------------
*/

Route::fallback(function () {
    return response()->json([
        'message' => 'Route Tidak Ditemukan'
    ], 404);
});
