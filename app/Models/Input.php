<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Input extends Model
{
    use HasFactory;

    protected $fillable = [
        'regency_id',
        'stunting', 'prelakteal', 'asi_eksklusif', 'mp_asi', 'pemantauan',
        'target_stunting', 'target_prelakteal', 'target_asi', 'target_mp_asi', 'target_pemantauan',
        'skor_stunting', 'skor_prelakteal', 'skor_asi', 'skor_mp_asi', 'skor_pemantauan',
        'skor_total', 'kategori_prioritas', 'batch_code'
    ];

    public function regency()
    {
        return $this->belongsTo(Regency::class);
    }
}
