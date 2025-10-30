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
            $table->foreignId('regency_id')->constrained('regencies')->onDelete('cascade');

            // inputan manual
            $table->float('stunting')->nullable();
            $table->float('prelakteal')->nullable();
            $table->float('asi_eksklusif')->nullable();
            $table->float('mp_asi')->nullable();
            $table->float('pemantauan')->nullable();

            // target
            $table->float('target_stunting')->nullable();
            $table->float('target_prelakteal')->nullable();
            $table->float('target_asi')->nullable();
            $table->float('target_mp_asi')->nullable();
            $table->float('target_pemantauan')->nullable();

            // hasil logic (skor)
            $table->float('skor_stunting')->nullable();
            $table->float('skor_prelakteal')->nullable();
            $table->float('skor_asi')->nullable();
            $table->float('skor_mp_asi')->nullable();
            $table->float('skor_pemantauan')->nullable();

            // total & kategori
            $table->float('skor_total')->nullable();
            $table->string('kategori_prioritas')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inputs');
    }
};
