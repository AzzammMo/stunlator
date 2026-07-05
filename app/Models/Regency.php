<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Regency extends Model
{
    use HasFactory;

    protected $fillable = [
        'province_id',
        'code',
        'name'
    ];

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function inputs()
    {
        return $this->hasMany(Input::class);
    }
}
