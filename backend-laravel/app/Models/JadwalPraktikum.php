<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPraktikum extends Model
{
    protected $table = 'jadwal_praktikum';
    public $timestamps = false;

    protected $fillable = [
        'laboratorium_id',
        'mata_kuliah',
        'dosen',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'jumlah_peserta',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function laboratorium(): BelongsTo
    {
        return $this->belongsTo(Laboratorium::class, 'laboratorium_id');
    }
}
