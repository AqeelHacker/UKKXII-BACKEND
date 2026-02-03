<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stan extends Model
{
    use HasFactory;

    protected $table = 'stan';

    protected $fillable = [
        'nama_stan',
        'nama_pemilik',
        'telp',
        'id_user'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function menu()
    {
        return $this->hasMany(Menu::class, 'id_stan');
    }

    public function diskon()
{
    return $this->hasMany(Diskon::class, 'id_stan');
}

}
