<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Diskon extends Model
{
    protected $table = 'diskon';

    protected $fillable = [
        'nama_diskon',
        'persen',
        'tanggal_mulai',
        'tanggal_selesai',
        'id_stan'
    ];

    public function stan()
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }
}
