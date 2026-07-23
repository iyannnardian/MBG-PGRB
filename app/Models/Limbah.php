<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Limbah extends Model
{
    use HasFactory;

    protected $table = 'limbahs';
    protected $primaryKey = 'id_limbah';

    protected $fillable = [
        'nama_limbah',
        'berat',
        'satuan',
        'tanggal',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'berat' => 'float',
    ];
}
