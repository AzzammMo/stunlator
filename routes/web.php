<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InputController;

Route::get('/', [InputController::class, 'index'])->name('input.index');

Route::post('/submit', [InputController::class, 'store'])->name('input.store');

Route::get('/riwayat', [InputController::class, 'riwayat'])->name('input.riwayat');

Route::get('/get-regencies/{province_id}', [InputController::class, 'getRegencies']);

// 🔹 Route baru untuk export CSV & heatmap
Route::get('/export-csv/{batch_code}', [InputController::class, 'exportCsv'])->name('input.exportCsv');
Route::get('/heatmap/{batch_code}', [InputController::class, 'heatmap'])->name('input.heatmap');
Route::delete('input/batch/{batch_code}', [InputController::class, 'destroyBatch'])->name('input.destroyBatch');


