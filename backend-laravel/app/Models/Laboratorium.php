<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratorium extends Model
{
    protected $table = 'laboratorium';
    public $timestamps = false;

    protected $fillable = ['nama', 'kapasitas'];

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class, 'laboratorium_id');
    }

    public function jadwalPraktikum(): HasMany
    {
        return $this->hasMany(JadwalPraktikum::class, 'laboratorium_id');
    }
}
