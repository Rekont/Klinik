<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Antrian extends Model
{
    use HasFactory;

    protected $fillable = [
        'pasien_id',
        'dokter_id',
        'jadwal_id',
        'nomor_antrian',
        'status',
        'tanggal'
    ];

    public function pasien()
    {
        return $this->belongsTo(Pasien::class);
    }

    public function dokter()
    {
        return $this->belongsTo(Dokter::class);
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }

    // 🔥 Generate nomor antrian otomatis
    public static function generateNomor($dokter_id, $tanggal)
    {
        $count = self::where('dokter_id', $dokter_id)
            ->whereDate('tanggal', $tanggal)
            ->count();

        return 'A' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }
}
