<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Testing\Fluent\Concerns\Has;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Siswa;
use App\Models\Stan;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'username',
        'password',
        'role'
    ];

    protected $hidden = [
        'password',
    ];

    // Relasi ke siswa
    public function siswa()
    {
        return $this->hasOne(Siswa::class, 'id_user');
    }

    public function stan()
    {
        return $this->hasOne(Stan::class, 'id_user');
    }
}
