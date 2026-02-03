<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $fillable = [
        'id_siswa',
        'id_stan',
        'total_harga',
        'status'
    ];

    public function detail()
    {
        return $this->hasMany(TransaksiDetail::class, 'id_transaksi');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }

    public function stan()
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }
}

