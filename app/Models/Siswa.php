<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    use HasFactory;

    protected $table = 'siswa';
    protected $primaryKey = 'id'; // atau 'id_siswa' jika primary key-nya id_siswa
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'nama_siswa',
        'alamat',
        'telp',
        'foto',
        'id_user'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
