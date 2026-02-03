<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'menu';

    protected $fillable = [
        'nama_menu',
        'harga',
        'jenis',
        'deskripsi',
        'foto',
        'id_stan'
    ];

    public function stan()
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }
}
