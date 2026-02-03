<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\TransaksiController;
use App\Http\Controllers\Api\DiskonController;


Route::post('/register/siswa', [AuthController::class, 'registerSiswa']);
Route::post('/register/stan', [AuthController::class, 'registerStan']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware('role:siswa')->group(function () {
        Route::get('/siswa/profile', [ProfileController::class, 'siswa']);
    });

    Route::middleware('role:admin_stan')->group(function () {
        Route::get('/stan/profile', [ProfileController::class, 'stan']);
    });
});

Route::middleware(['auth:sanctum'])->group(function () {

    // SISWA & STAN BOLEH AKSES
    Route::get('/menu', [MenuController::class, 'index']);

    // KHUSUS ADMIN STAN
    Route::middleware('role:admin_stan')->group(function () {
        Route::post('/menu', [MenuController::class, 'store']);
        Route::put('/menu/{id}', [MenuController::class, 'update']);
        Route::delete('/menu/{id}', [MenuController::class, 'destroy']);
        Route::get('/diskon', [DiskonController::class, 'index']);
        Route::post('/diskon', [DiskonController::class, 'store']);
        Route::put('/diskon/{id}', [DiskonController::class, 'update']);
        Route::delete('/diskon/{id}', [DiskonController::class, 'destroy']);
    });
});

Route::middleware(['auth:sanctum', 'role:siswa'])->group(function () {
    Route::post('/transaksi', [TransaksiController::class, 'store']);
});

Route::middleware(['auth:sanctum', 'role:siswa'])->group(function () {
    Route::get('/transaksi/siswa', [TransaksiController::class, 'riwayatSiswa']);
});

Route::middleware(['auth:sanctum', 'role:admin_stan'])->group(function () {
    Route::get('/transaksi/stan', [TransaksiController::class, 'riwayatStan']);
});

Route::middleware('auth:sanctum')->get(
    '/transaksi/{id}',
    [TransaksiController::class, 'detail']
);

Route::middleware(['auth:sanctum'])->patch(
    '/transaksi/{id}/status',
    [TransaksiController::class, 'updateStatus']
);
