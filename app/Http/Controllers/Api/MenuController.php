<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    // LIST MENU
    public function index(Request $request)
    {
        $query = Menu::query();
        $user = $request->user();

        // JIKA ADMIN STAN → hanya menu miliknya
        if ($user && $user->stan) {
            $query->where('id_stan', $user->stan->id);
        }

        // JIKA SISWA → pakai query param
        if ($request->has('id_stan')) {
            $query->where('id_stan', $request->id_stan);
        }

        return response()->json([
            'data' => $query->get()
        ]);
    }

    // TAMBAH MENU
    public function store(Request $request)
    {
        $request->validate([
            'nama_menu' => 'required',
            'harga' => 'required|numeric',
            'jenis' => 'required|in:makanan,minuman'
        ]);

        $user = $request->user();
        $stan = $user->stan ?? null;

        if (!$stan) {
            return response()->json([
                'message' => 'Stan tidak ditemukan'
            ], 404);
        }

        $menu = Menu::create([
            'nama_menu' => $request->nama_menu,
            'harga' => $request->harga,
            'jenis' => $request->jenis,
            'deskripsi' => $request->deskripsi,
            'id_stan' => $stan->id
        ]);

        return response()->json([
            'message' => 'Menu berhasil ditambahkan',
            'data' => $menu
        ], 201);
    }

    // UPDATE MENU
    public function update(Request $request, $id)
    {
        $menu = Menu::findOrFail($id);

        $user = $request->user();
        $stan = $user->stan ?? null;

        if (!$stan || $menu->id_stan !== $stan->id) {
            return response()->json([
                'message' => 'Akses ditolak'
            ], 403);
        }

        $menu->update($request->only([
            'nama_menu',
            'harga',
            'jenis',
            'deskripsi'
        ]));

        return response()->json([
            'message' => 'Menu berhasil diupdate',
            'data' => $menu
        ]);
    }

    // DELETE MENU
    public function destroy(Request $request, $id)
    {
        $menu = Menu::findOrFail($id);

        $user = $request->user();
        $stan = $user->stan ?? null;

        if (!$stan || $menu->id_stan !== $stan->id) {
            return response()->json([
                'message' => 'Akses ditolak'
            ], 403);
        }

        $menu->delete();

        return response()->json([
            'message' => 'Menu berhasil dihapus'
        ]);
    }
}
