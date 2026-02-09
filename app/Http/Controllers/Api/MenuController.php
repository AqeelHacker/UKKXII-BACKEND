<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    // =======================
    // LIST MENU
    // =======================
    public function index(Request $request)
    {
        $query = Menu::with('stan'); // eager loading relasi stan
        $user = $request->user();

        // JIKA ADMIN STAN → hanya menu miliknya
        if ($user && $user->stan) {
            $query->where('id_stan', $user->stan->id);
        }

        // JIKA SISWA → bisa filter by id_stan (untuk lihat menu stan tertentu)
        if ($request->has('id_stan')) {
            $query->where('id_stan', $request->id_stan);
        }

        // Bisa juga filter by jenis
        if ($request->has('jenis')) {
            $query->where('jenis', $request->jenis);
        }

        return response()->json([
            'data' => $query->get()
        ]);
    }

    // =======================
    // TAMBAH MENU (+ UPLOAD FOTO)
    // =======================
    public function store(Request $request)
    {
        $request->validate([
            'nama_menu' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'jenis' => 'required|in:makanan,minuman',
            'deskripsi' => 'nullable|string',
            'foto' => 'required|image|mimes:jpg,jpeg,png|max:2048' // FOTO WAJIB
        ]);

        $user = $request->user();
        $stan = $user->stan ?? null;

        if (!$stan) {
            return response()->json([
                'message' => 'Stan tidak ditemukan untuk user ini'
            ], 404);
        }

        // HANDLE UPLOAD FOTO
        $file = $request->file('foto');
        $namaFile = time() . '_' . $file->getClientOriginalName();
        $file->storeAs('public/menu', $namaFile);

        // CREATE MENU
        $menu = Menu::create([
            'nama_menu' => $request->nama_menu,
            'harga' => $request->harga,
            'jenis' => $request->jenis,
            'deskripsi' => $request->deskripsi,
            'foto' => $namaFile,
            'id_stan' => $stan->id
        ]);

        return response()->json([
            'message' => 'Menu berhasil ditambahkan',
            'data' => $menu
        ], 201);
    }

    // =======================
    // UPDATE MENU (+ GANTI FOTO OPTIONAL)
    // =======================
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_menu' => 'sometimes|string|max:100',
            'harga' => 'sometimes|numeric|min:0',
            'jenis' => 'sometimes|in:makanan,minuman',
            'deskripsi' => 'nullable|string',
            'foto' => 'sometimes|image|mimes:jpg,jpeg,png|max:2048' // FOTO OPTIONAL
        ]);

        $menu = Menu::findOrFail($id);

        $user = $request->user();
        $stan = $user->stan ?? null;

        // SECURITY: Cek ownership
        if (!$stan || $menu->id_stan !== $stan->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk mengubah menu ini'
            ], 403);
        }

        // Kumpulkan data yang akan diupdate
        $data = $request->only([
            'nama_menu',
            'harga',
            'jenis',
            'deskripsi'
        ]);

        // HANDLE FOTO (jika ada foto baru)
        if ($request->hasFile('foto')) {
            // Hapus foto lama dari storage
            if ($menu->foto && Storage::exists('public/menu/' . $menu->foto)) {
                Storage::delete('public/menu/' . $menu->foto);
            }

            // Upload foto baru
            $file = $request->file('foto');
            $namaFile = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('public/menu', $namaFile);

            $data['foto'] = $namaFile;
        }

        // Update menu (1x aja!)
        $menu->update($data);

        return response()->json([
            'message' => 'Menu berhasil diupdate',
            'data' => $menu->fresh()
        ]);
    }

    // =======================
    // DELETE MENU (+ HAPUS FOTO OTOMATIS)
    // =======================
    public function destroy(Request $request, $id)
    {
        $menu = Menu::findOrFail($id);

        $user = $request->user();
        $stan = $user->stan ?? null;

        // SECURITY: Cek ownership
        if (!$stan || $menu->id_stan !== $stan->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk menghapus menu ini'
            ], 403);
        }

        // HAPUS FOTO dari storage
        if ($menu->foto && Storage::exists('public/menu/' . $menu->foto)) {
            Storage::delete('public/menu/' . $menu->foto);
        }

        // HAPUS MENU dari database
        $menu->delete();

        return response()->json([
            'message' => 'Menu berhasil dihapus'
        ]);
    }

    // =======================
    // DETAIL MENU (BONUS - untuk lihat 1 menu aja)
    // =======================
    public function show($id)
    {
        $menu = Menu::with('stan')->findOrFail($id);

        return response()->json([
            'data' => $menu
        ]);
    }
}