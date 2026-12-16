<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPemeliharaan extends Model
{
    protected $table = 'jadwal_pemeliharaan';
    public $timestamps = false;

    protected $fillable = [
        'aset_id',
        'tanggal_rencana',
        'tanggal_realisasi',
    ];

    protected $casts = [
        'tanggal_rencana' => 'date',
        'tanggal_realisasi' => 'date',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }
}
