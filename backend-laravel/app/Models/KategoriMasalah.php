<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriMasalah extends Model
{
    protected $table = 'kategori_masalah';
    public $timestamps = false;

    protected $fillable = ['nama', 'layanan'];

    public function tiketKerusakan(): HasMany
    {
        return $this->hasMany(TiketKerusakan::class, 'kategori_id');
    }
}
