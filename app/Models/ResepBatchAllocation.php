<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ResepBatchAllocation extends Model {
    protected $table = 'resep_batch_allocations';
    protected $primaryKey = 'id_allocation';
    protected $fillable = ['id_detail', 'id_batch', 'jumlah_diambil'];

    public function resepDetail() { return $this->belongsTo(ResepDetail::class, 'id_detail', 'id_detail'); }
    public function stockBatch() { return $this->belongsTo(StockBatch::class, 'id_batch', 'id_batch'); }
}