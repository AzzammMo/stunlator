<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inputs', function (Blueprint $table) {
            $table->id();

            // Data wilayah
            $table->year('tahun');
            $table->foreignId('province_id')
                  ->constrained('provinces')
                  ->cascadeOnDelete();
            $table->foreignId('regency_id')
                  ->constrained('regencies')
                  ->cascadeOnDelete();

            // Capaian indikator (%)
            $table->float('stunting')->nullable();
            $table->float('imd')->nullable();
            $table->float('kolostrum')->nullable();
            $table->float('prelakteal')->nullable();
            $table->float('asi_eksklusif')->nullable();
            $table->float('mp_asi')->nullable();
            $table->float('pemantauan')->nullable();

            // Skor indikator (hasil perhitungan otomatis)
            $table->unsignedTinyInteger('skor_stunting')->nullable();
            $table->unsignedTinyInteger('skor_imd')->nullable();
            $table->unsignedTinyInteger('skor_kolostrum')->nullable();
            $table->unsignedTinyInteger('skor_prelakteal')->nullable();
            $table->unsignedTinyInteger('skor_asi')->nullable();
            $table->unsignedTinyInteger('skor_mp_asi')->nullable();
            $table->unsignedTinyInteger('skor_pemantauan')->nullable();

            // Status indikator (hasil perhitungan otomatis)
            $table->enum('status_stunting', ['Tercapai', 'Belum Tercapai'])->nullable();
            $table->enum('status_imd', ['Tercapai', 'Belum Tercapai'])->nullable();
            $table->enum('status_kolostrum', ['Tercapai', 'Belum Tercapai'])->nullable();
            $table->enum('status_prelakteal', ['Tercapai', 'Belum Tercapai'])->nullable();
            $table->enum('status_asi', ['Tercapai', 'Belum Tercapai'])->nullable();
            $table->enum('status_mp_asi', ['Tercapai', 'Belum Tercapai'])->nullable();
            $table->enum('status_pemantauan', ['Tercapai', 'Belum Tercapai'])->nullable();

            // Hasil akhir
            $table->unsignedTinyInteger('skor_total')->nullable();
            $table->enum('kategori_prioritas', [
                'Rendah',
                'Sedang',
                'Tinggi',
            ])->nullable();

            $table->timestamps();

            // Mencegah data ganda: satu kabupaten/kota hanya boleh sekali per tahun
            $table->unique(['tahun', 'regency_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inputs');
    }
};