<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Antrian extends Model
{
    use HasFactory;

    protected $table = 'antrian'; // Sesuaikan dengan nama tabel di database Anda ('antrian' atau 'antrians')

    protected $fillable = [
        'pasien_id',
        'poli',
        'nomor_antrian',
        'jenis_kelamin',
        'status',
    ];

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }
}
