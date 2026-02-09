<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Diskon;
use Illuminate\Http\Request;

class DiskonController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $diskon = Diskon::where('id_stan', $user->stan->id)
                       ->orderBy('created_at', 'desc')
                       ->get();
        return response()->json(['data' => $diskon]);
    }

    // --- HELPER FUNCTION UNTUK CEK BENTROK ---
    private function checkOverlap($stanId, $start, $end, $tipe, $jenis, $ignoreId = null)
    {
        $query = Diskon::where('id_stan', $stanId)
            ->where(function ($q) use ($start, $end) {
                $q->where('tanggal_mulai', '<=', $end)
                  ->where('tanggal_selesai', '>=', $start);
            });

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        // Ambil diskon yang bentrok tanggalnya
        $existingDiscounts = $query->get();

        foreach ($existingDiscounts as $existing) {
            if ($tipe === 'global') {
                return "Tidak bisa tambah Diskon Global. Sudah ada diskon '{$existing->nama_diskon}' ({$existing->tipe_diskon}) di periode tersebut.";
            }
            if ($existing->tipe_diskon === 'global') {
                return "Sudah ada Diskon Global '{$existing->nama_diskon}' di periode tersebut. Tidak bisa menambah diskon per jenis.";
            }
            if ($tipe === 'per_jenis' && $existing->tipe_diskon === 'per_jenis') {
                // Skenario 1: Makanan vs Makanan -> ERROR
                if ($jenis === $existing->jenis_menu) {
                    return "Sudah ada diskon untuk {$jenis} ('{$existing->nama_diskon}') di periode tersebut.";
                }
            }
        }
        return null; 
    }

    public function store(Request $request)
    {
        if (!$request->expectsJson()) return response()->json(['message' => 'Invalid request'], 400);

        $request->validate([
            'nama_diskon' => 'required|string',
            'persen' => 'required|numeric|min:1|max:100',
            'tipe_diskon' => 'required|in:global,per_jenis',
            'jenis_menu' => 'required_if:tipe_diskon,per_jenis|nullable|in:makanan,minuman',
            'tanggal_mulai' => 'required|date', 
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai'
        ]);

        // ✅ PANGGIL FUNGSI CEK LOGIC
        $errorMsg = $this->checkOverlap(
            $request->user()->stan->id,
            $request->tanggal_mulai,
            $request->tanggal_selesai,
            $request->tipe_diskon,
            $request->jenis_menu
        );

        if ($errorMsg) {
            return response()->json(['message' => $errorMsg], 400); // 400 Bad Request
        }

        $diskon = Diskon::create([
            'nama_diskon' => $request->nama_diskon,
            'persen' => $request->persen,
            'tipe_diskon' => $request->tipe_diskon,
            'jenis_menu' => ($request->tipe_diskon == 'global') ? null : $request->jenis_menu,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'status' => 'aktif',
            'id_stan' => $request->user()->stan->id
        ]);

        return response()->json(['message' => 'Diskon berhasil ditambahkan', 'data' => $diskon], 201);
    }

    public function update(Request $request, $id)
    {
        $diskon = Diskon::findOrFail($id);
        if ($diskon->id_stan !== $request->user()->stan->id) return response()->json(['message' => 'Akses ditolak'], 403);

        $request->validate([
            'nama_diskon' => 'required|string',
            'persen' => 'required|numeric|min:1|max:100',
            'tipe_diskon' => 'required|in:global,per_jenis',
            'jenis_menu' => 'required_if:tipe_diskon,per_jenis|nullable|in:makanan,minuman',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai'
        ]);

        // ✅ PANGGIL FUNGSI CEK LOGIC (Dengan Ignore ID diri sendiri)
        $errorMsg = $this->checkOverlap(
            $request->user()->stan->id,
            $request->tanggal_mulai,
            $request->tanggal_selesai,
            $request->tipe_diskon,
            $request->jenis_menu,
            $diskon->id // ID yang sedang diedit di-ignore
        );

        if ($errorMsg) {
            return response()->json(['message' => $errorMsg], 400);
        }

        $diskon->update([
            'nama_diskon' => $request->nama_diskon,
            'persen' => $request->persen,
            'tipe_diskon' => $request->tipe_diskon,
            'jenis_menu' => ($request->tipe_diskon == 'global') ? null : $request->jenis_menu,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai
        ]);

        return response()->json(['message' => 'Diskon berhasil diupdate', 'data' => $diskon]);
    }

    public function destroy(Request $request, $id)
    {
        $diskon = Diskon::findOrFail($id);
        if ($diskon->id_stan !== $request->user()->stan->id) return response()->json(['message' => 'Akses ditolak'], 403);
        $diskon->delete();
        return response()->json(['message' => 'Diskon berhasil dihapus']);
    }
}