<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    // =======================
    // GET PROFILE
    // =======================

    public function siswa(Request $request)
    {
        return response()->json([
            'data' => $request->user()->siswa
        ]);
    }

    public function stan(Request $request)
    {
        return response()->json([
            'data' => $request->user()->stan
        ]);
    }
    
    // =======================
    // UPDATE PROFILE DATA (TANPA FOTO)
    // =======================

    public function updateSiswa(Request $request)
    {
        $request->validate([
            'nama_siswa' => 'sometimes|string',
            'alamat' => 'sometimes|string',
            'telp' => 'sometimes|string'
        ]);

        $siswa = $request->user()->siswa;

        if (!$siswa) {
            return response()->json([
                'message' => 'Data siswa tidak ditemukan'
            ], 404);
        }

        $data = $request->only(['nama_siswa', 'alamat', 'telp']);
        $siswa->update($data);

        return response()->json([
            'message' => 'Profile siswa berhasil diupdate',
            'data' => $siswa->fresh()
        ]);
    }

    public function updateStan(Request $request)
    {
        $request->validate([
            'nama_stan' => 'sometimes|string',
            'nama_pemilik' => 'sometimes|string',
            'telp' => 'sometimes|string'
        ]);

        $stan = $request->user()->stan;

        if (!$stan) {
            return response()->json([
                'message' => 'Stan tidak ditemukan untuk user ini'
            ], 404);
        }

        $data = $request->only(['nama_stan', 'nama_pemilik', 'telp']);
        $stan->update($data);

        return response()->json([
            'message' => 'Profile stan berhasil diupdate',
            'data' => $stan->fresh()
        ]);
    }

    // =======================
    // UPLOAD/UPDATE FOTO PROFILE
    // =======================

    public function uploadFotoProfileSiswa(Request $request)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        $siswa = $request->user()->siswa;

        if (!$siswa) {
            return response()->json([
                'message' => 'Data siswa tidak ditemukan'
            ], 404);
        }

        // Hapus foto lama jika ada
        if ($siswa->foto && Storage::exists('public/profile/' . $siswa->foto)) {
            Storage::delete('public/profile/' . $siswa->foto);
        }

        // Upload foto baru
        $file = $request->file('foto');
        $namaFile = time() . '_' . $file->getClientOriginalName();
        $file->storeAs('public/profile', $namaFile);

        $siswa->update(['foto' => $namaFile]);

        return response()->json([
            'message' => 'Foto profile berhasil diupload',
            'data' => $siswa->fresh()
        ]);
    }

    public function uploadFotoProfileStan(Request $request)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        $stan = $request->user()->stan;

        if (!$stan) {
            return response()->json([
                'message' => 'Stan tidak ditemukan untuk user ini'
            ], 404);
        }

        // Hapus foto lama jika ada
        if ($stan->foto && Storage::exists('public/profile/' . $stan->foto)) {
            Storage::delete('public/profile/' . $stan->foto);
        }

        // Upload foto baru
        $file = $request->file('foto');
        $namaFile = time() . '_' . $file->getClientOriginalName();
        $file->storeAs('public/profile', $namaFile);

        $stan->update(['foto' => $namaFile]);

        return response()->json([
            'message' => 'Foto profile berhasil diupload',
            'data' => $stan->fresh()
        ]);
    }

    // =======================
    // HAPUS FOTO PROFILE
    // =======================

    public function hapusFotoProfileSiswa(Request $request)
    {
        $siswa = $request->user()->siswa;

        if (!$siswa) {
            return response()->json([
                'message' => 'Data siswa tidak ditemukan'
            ], 404);
        }

        if ($siswa->foto && Storage::exists('public/profile/' . $siswa->foto)) {
            Storage::delete('public/profile/' . $siswa->foto);
        }

        $siswa->update(['foto' => null]);

        return response()->json([
            'message' => 'Foto profile berhasil dihapus',
            'data' => $siswa->fresh()
        ]);
    }

    public function hapusFotoProfileStan(Request $request)
    {
        $stan = $request->user()->stan;

        if (!$stan) {
            return response()->json([
                'message' => 'Stan tidak ditemukan untuk user ini'
            ], 404);
        }

        if ($stan->foto && Storage::exists('public/profile/' . $stan->foto)) {
            Storage::delete('public/profile/' . $stan->foto);
        }

        $stan->update(['foto' => null]);

        return response()->json([
            'message' => 'Foto profile berhasil dihapus',
            'data' => $stan->fresh()
        ]);
    }
}