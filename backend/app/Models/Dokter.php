<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Dokter extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'spesialis'
    ];

    public function jadwals()
    {
        return $this->hasMany(Jadwal::class);
    }

    public function antrians()
    {
        return $this->hasMany(Antrian::class);
    }
}
