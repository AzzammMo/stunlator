<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InputController;

// Halaman input utama (dashboard satu halaman, tanpa login)
Route::get('/', [InputController::class, 'index'])->name('input.index');

// AJAX: ambil kabupaten/kota berdasarkan provinsi
Route::get('/input/regencies/{province_id}', [InputController::class, 'getRegencies'])->name('input.getRegencies');
Route::get('/input/regencies/{province_id}/{regency_id}', [InputController::class, 'getRegencies'])->name('input.getRegenciesWithSelected');


// Simpan / perbarui data satu kabupaten/kota (tombol "Simpan Kabupaten/Kota")
Route::post('/submit', [InputController::class, 'store'])->name('input.store');

// AJAX: ambil data rekapitulasi (mengisi tabel "Rekapitulasi per Kabupaten/Kota")
Route::get('/rekapitulasi', [InputController::class, 'rekapitulasi'])->name('input.rekapitulasi');

// Hapus satu baris data kabupaten/kota dari rekapitulasi
Route::delete('/input/{id}', [InputController::class, 'destroy'])->name('input.destroy');

// Ekspor Excel (Sheet: Hasil_Perhitungan, Rekapitulasi, Referensi_Skor)
Route::get('/export', [InputController::class, 'exportExcel'])->name('input.export');