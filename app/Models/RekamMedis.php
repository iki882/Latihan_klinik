<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RekamMedis extends Model {
    protected $table = 'rekam_medis';
    protected $primaryKey = 'id_rm';
    protected $fillable = ['id_kunjungan', 'id_pasien', 'id_dokter', 'keluhan', 'diagnosis'];

    public function kunjungan() {
        
    return $this->belongsTo(Kunjungan::class, 'id_kunjungan', 'id_kunjungan'); }

    public function pasien() { 
        
    return $this->belongsTo(Pasien::class, 'id_pasien', 'id_pasien'); }

    public function dokter() { 
        
    return $this->belongsTo(User::class, 'id_dokter', 'id_user'); }
    
    public function resepDetails() { 
        
    return $this->hasMany(ResepDetail::class, 'id_rm', 'id_rm'); }
}