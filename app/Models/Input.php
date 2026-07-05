<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Input extends Model
{
    protected $fillable = [
        'tahun',
        'province_id',
        'regency_id',

        // Capaian
        'stunting',
        'imd',
        'kolostrum',
        'prelakteal',
        'asi_eksklusif',
        'mp_asi',
        'pemantauan',

        // Skor
        'skor_stunting',
        'skor_imd',
        'skor_kolostrum',
        'skor_prelakteal',
        'skor_asi',
        'skor_mp_asi',
        'skor_pemantauan',

        // Status
        'status_stunting',
        'status_imd',
        'status_kolostrum',
        'status_prelakteal',
        'status_asi',
        'status_mp_asi',
        'status_pemantauan',

        // Hasil akhir
        'skor_total',
        'kategori_prioritas',
    ];

    protected $casts = [
        'tahun'         => 'integer',
        'stunting'      => 'float',
        'imd'           => 'float',
        'kolostrum'     => 'float',
        'prelakteal'    => 'float',
        'asi_eksklusif' => 'float',
        'mp_asi'        => 'float',
        'pemantauan'    => 'float',

        'skor_stunting'   => 'integer',
        'skor_imd'        => 'integer',
        'skor_kolostrum'  => 'integer',
        'skor_prelakteal' => 'integer',
        'skor_asi'        => 'integer',
        'skor_mp_asi'     => 'integer',
        'skor_pemantauan' => 'integer',

        'skor_total' => 'integer',
    ];

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function regency(): BelongsTo
    {
        return $this->belongsTo(Regency::class);
    }
}