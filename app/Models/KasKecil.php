<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KasKecil extends Model
{
    use HasFactory;

    protected $table = 'kas_kecils';
    protected $primaryKey = 'id_kas';

    protected $fillable = [
        'tanggal',
        'keterangan',
        'nama_toko',
        'jumlah',
        'qty',
        'id_satuan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'float',
        'qty' => 'float',
    ];

    public function satuan()
    {
        return $this->belongsTo(Satuan::class, 'id_satuan', 'id_satuan');
    }
}
