<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TiketKerusakan extends Model
{
    protected $table = 'tiket_kerusakan';
    public $timestamps = false;

    protected $fillable = [
        'nomor_tiket',
        'aset_id',
        'kategori_id',
        'teknisi_id',
        'urgensi',
        'status',
        'tanggal_lapor',
        'tanggal_respons',
        'target_selesai',
        'tanggal_selesai',
        'biaya',
        'eskalasi',
    ];

    protected $casts = [
        'tanggal_lapor' => 'datetime',
        'tanggal_respons' => 'datetime',
        'target_selesai' => 'datetime',
        'tanggal_selesai' => 'datetime',
        'biaya' => 'decimal:2',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function kategoriMasalah(): BelongsTo
    {
        return $this->belongsTo(KategoriMasalah::class, 'kategori_id');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Teknisi::class, 'teknisi_id');
    }
}
