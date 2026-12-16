<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teknisi extends Model
{
    protected $table = 'teknisi';
    public $timestamps = false;

    protected $fillable = ['nama', 'tim'];

    public function tiketKerusakan(): HasMany
    {
        return $this->hasMany(TiketKerusakan::class, 'teknisi_id');
    }
}
