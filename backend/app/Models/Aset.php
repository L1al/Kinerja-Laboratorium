<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aset extends Model
{
    protected $table = 'aset';
    public $timestamps = false;

    protected $fillable = [
        'kode_aset',
        'nama',
        'kategori_aset_id',
        'laboratorium_id',
        'status',
        'tahun_pengadaan',
        'harga',
    ];

    public function kategoriAset(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_aset_id');
    }

    public function laboratorium(): BelongsTo
    {
        return $this->belongsTo(Laboratorium::class, 'laboratorium_id');
    }

    public function tiketKerusakan(): HasMany
    {
        return $this->hasMany(TiketKerusakan::class, 'aset_id');
    }

    public function jadwalPemeliharaan(): HasMany
    {
        return $this->hasMany(JadwalPemeliharaan::class, 'aset_id');
    }
}
