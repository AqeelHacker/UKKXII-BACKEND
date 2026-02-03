<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Diskon;
use Illuminate\Http\Request;

class DiskonController extends Controller
{
    // LIST DISKON
    public function index(Request $request)
    {
        $user = $request->user();

        $diskon = Diskon::where('id_stan', $user->stan->id)->get();

        return response()->json([
            'data' => $diskon
        ]);
    }

    // TAMBAH DISKON
    public function store(Request $request)
    {
        $request->validate([
            'nama_diskon' => 'required',
            'persen' => 'required|numeric|min:1|max:100',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date'
        ]);

        $diskon = Diskon::create([
            'nama_diskon' => $request->nama_diskon,
            'persen' => $request->persen,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'id_stan' => $request->user()->stan->id
        ]);

        return response()->json([
            'message' => 'Diskon berhasil ditambahkan',
            'data' => $diskon
        ], 201);
    }

    // UPDATE DISKON
    public function update(Request $request, $id)
    {
        $diskon = Diskon::findOrFail($id);

        if ($diskon->id_stan !== $request->user()->stan->id) {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        $diskon->update($request->only([
            'nama_diskon',
            'persen',
            'tanggal_mulai',
            'tanggal_selesai'
        ]));

        return response()->json([
            'message' => 'Diskon berhasil diupdate',
            'data' => $diskon
        ]);
    }

    // DELETE DISKON
    public function destroy(Request $request, $id)
    {
        $diskon = Diskon::findOrFail($id);

        if ($diskon->id_stan !== $request->user()->stan->id) {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        $diskon->delete();

        return response()->json([
            'message' => 'Diskon berhasil dihapus'
        ]);
    }
}
