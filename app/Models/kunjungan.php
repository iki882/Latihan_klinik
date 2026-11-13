<?php

namespace App\Models;

use Iluminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class kunjungan extends Model
{
    use HasFactory;

    protected $table = 'kunjungan';
    protected $primaryKey = 'id_kunjungan';

    protected $fillable = [
        'no_Antrian',
        'id_pasien',
        'id_Dokter',
        'poli',
        'jenis_kelamin',
        'tgl_kunjungan',
        'status',
        'biaya_konsultasi',
        'total_biaya_obat',
        'grand_total',
    ];

    protected $casts = [
        'tgl_kunjungan' => 'date',
    ];

    //relasi kunjungan milik satu pasien
    public function pasien()
    {
        return $this->belongsTo(pasien::class, 'id_pasien', 'id_pasien');
    }

    //relasi kunjungan milik satu dokter
    public function dokter()
    {
        return $this->belongsTo(User::class, 'id_dokter', 'id_User');
    }

    //relasi kunjungan memiliki rekam medis
    public function rekamMedis()
    {
        return $this->hasOne(RekamMedis::class, 'id_kunjungan', 'id_kunjungan');
    }
}
