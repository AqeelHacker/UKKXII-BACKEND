<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\DB;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Models\Menu;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TransaksiController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'id_stan' => 'required|exists:stan,id',
            'items' => 'required|array',
            'items.*.id_menu' => 'required|exists:menu,id',
            'items.*.qty' => 'required|integer|min:1',
        ]);

        $siswa = $request->user()->siswa;

        // VALIDASI MENU MILIK STAN
        foreach ($request->items as $item) {
            $menu = Menu::find($item['id_menu']);

            if (!$menu) {
                return response()->json([
                    'message' => 'Menu tidak ditemukan'
                ], 404);
            }

            if ($menu->id_stan != $request->id_stan) {
                return response()->json([
                    'message' => 'Menu tidak sesuai dengan stan transaksi'
                ], 400);
            }
        }

        DB::beginTransaction();

        try {
            $transaksi = Transaksi::create([
                'id_siswa' => $siswa->id,
                'id_stan' => $request->id_stan,
                'total_harga' => 0
            ]);

            $total = 0;

            foreach ($request->items as $item) {
                $menu = Menu::findOrFail($item['id_menu']);
                $subtotal = $menu->harga * $item['qty'];

                TransaksiDetail::create([
                    'id_transaksi' => $transaksi->id,
                    'id_menu' => $menu->id,
                    'qty' => $item['qty'],
                    'harga' => $menu->harga,
                    'subtotal' => $subtotal
                ]);

                $total += $subtotal;
            }

            $transaksi->update(['total_harga' => $total]);

            DB::commit();

            return response()->json([
                'message' => 'Transaksi berhasil dibuat',
                'data' => $transaksi->load('detail.menu')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Gagal membuat transaksi',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function riwayatSiswa(Request $request)
    {
        $siswa = $request->user()->siswa;

        $transaksi = Transaksi::with('detail.menu')
            ->where('id_siswa', $siswa->id)
            ->latest()
            ->get();

        return response()->json([
            'data' => $transaksi
        ]);
    }

    public function riwayatStan(Request $request)
    {
        $stan = $request->user()->stan;

        $transaksi = Transaksi::with('detail.menu', 'siswa')
            ->where('id_stan', $stan->id)
            ->latest()
            ->get();

        return response()->json([
            'data' => $transaksi
        ]);
    }

    public function detail($id)
    {
        $transaksi = Transaksi::with('detail.menu', 'siswa', 'stan')
            ->findOrFail($id);

        return response()->json([
            'data' => $transaksi
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $user = $request->user();

        // hanya admin stan
        if ($user->role !== 'admin_stan') {
            return response()->json([
                'message' => 'Akses ditolak'
            ], 403);
        }

        $request->validate([
            'status' => 'required|in:dibayar,selesai'
        ]);

        $transaksi = Transaksi::findOrFail($id);

        // pastikan transaksi milik stan yang login
        if ($transaksi->id_stan !== $user->stan->id) {
            return response()->json([
                'message' => 'Bukan transaksi stan anda'
            ], 403);
        }

        // validasi alur status
        if ($transaksi->status === 'selesai') {
            return response()->json([
                'message' => 'Transaksi sudah selesai'
            ], 400);
        }

        $transaksi->update([
            'status' => $request->status
        ]);

        return response()->json([
            'message' => 'Status transaksi berhasil diupdate',
            'data' => $transaksi
        ]);
    }
}
