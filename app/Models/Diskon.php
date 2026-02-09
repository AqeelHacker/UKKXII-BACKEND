<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Diskon extends Model
{
    protected $table = 'diskon';

    protected $fillable = [
        'nama_diskon',
        'persen',
        'tipe_diskon',      // ← TAMBAH INI
        'jenis_menu',       // ← TAMBAH INI
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'id_stan'
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    // AUTO NONAKTIF (AMAN)
    protected static function booted()
    {
        static::retrieved(function ($diskon) {
            $today = Carbon::today();

            if (
                $diskon->status === 'aktif' &&
                $diskon->tanggal_selesai < $today
            ) {
                $diskon->status = 'nonaktif';
                $diskon->save();
            }
        });
    }

    // Scope untuk diskon aktif
    public function scopeAktif($query)
    {
        $today = Carbon::today();

        return $query
            ->where('status', 'aktif')
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today);
    }

    // ✅ BARU: Scope untuk filter berdasarkan jenis menu
    public function scopeUntukMenu($query, $jenisMenu)
    {
        return $query->where(function ($q) use ($jenisMenu) {
            $q->where('tipe_diskon', 'global')  // Diskon global
              ->orWhere(function ($q2) use ($jenisMenu) {
                  $q2->where('tipe_diskon', 'per_jenis')
                     ->where('jenis_menu', $jenisMenu);  // Diskon khusus jenis ini
              });
        });
    }

    public function stan()
    {
        return $this->belongsTo(Stan::class, 'id_stan');
    }
}