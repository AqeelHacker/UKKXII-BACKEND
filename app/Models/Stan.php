<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stan extends Model
{
    use HasFactory;

    protected $table = 'stan';
    protected $primaryKey = 'id'; // atau 'id_stan' jika primary key-nya id_stan
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'nama_stan',
        'nama_pemilik',
        'telp',
        'foto',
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
