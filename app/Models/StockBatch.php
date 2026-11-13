<?php

namespace App\Models;

use illuminate\Database\Eluquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    use HAsFactory;

    protected $table = 'stock_batch';
    protected $primaryKey = 'id_batch';

    protected $fillable = [
        'id_obat',
        'no_batch',
        'jumlah',
        'tgl_kadaluarsa',
    ];

    //relasi: batch memilik suatu obat tertentu
    public function obat()
    {
        return $this->belongsTo(Obat::class, 'id_obat', 'id_obat');
    }

    // relasi: tercatat dalam alokasi penyerahan resep
    public function batchAllocations()
    {
        return $this->hasMany(BatchAllocation::class, 'id_batch', 'id_batch');  
    }

}
