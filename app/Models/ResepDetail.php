<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ResepDetail extends Model {
    protected $table = 'resep_details';
    protected $primaryKey = 'id_detail';
    protected $fillable = ['id_rm', 'id_obat', 'jumlah_diminta', 'jumlah_diserahkan', 'harga_satuan', 'subtotal', 'dosis', 'status_penyerahan'];

    public function rekamMedis() {

        return $this->belongsTo(RekamMedis::class, 'id_rm', 'id_rm'); }

    public function obat() { 

        return $this->belongsTo(Obat::class, 'id_obat', 'id_obat'); }

    public function batchAllocations() { 

    return $this->hasMany(ResepBatchAllocation::class, 'id_detail', 'id_detail'); }
}