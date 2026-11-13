<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Obat extends Model
{
    use HasFactory;

    protected $table = 'obats';
    protected $primaryKey = 'id_obat';

    protected $fillable = [
        'kode_obat',
        'nama_obat',
        'satuan',
        'harga_jual',
        'stok_min',
    ];

    // Relasi: 1 Obat memiliki banyak stok batch (FEFO)
    public function stockBatches()
    {
        return $this->hasMany(StockBatch::class, 'id_obat', 'id_obat');
    }

    // Relasi: Obat dapat masuk ke dalam banyak detail resep
    public function resepDetails()
    {
        return $this->hasMany(ResepDetail::class, 'id_obat', 'id_obat');
    }
}