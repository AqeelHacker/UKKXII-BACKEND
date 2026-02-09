<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\DB;
use App\Models\Transaksi;
use App\Models\TransaksiDetail;
use App\Models\Menu;
use App\Http\Controllers\Controller;
use App\Models\Diskon;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\RekapPemasukanExport;

class TransaksiController extends Controller
{
    // =======================a
    // SISWA: BUAT TRANSAKSI
    // =======================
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

                $hargaAsli = $menu->harga;
                $diskonPersen = 0;
                $potongan = 0;
                $hargaFinal = $hargaAsli;

                $diskon = Diskon::aktif()
                    ->where('id_stan', $menu->id_stan)
                    ->untukMenu($menu->jenis)
                    ->orderBy('persen', 'desc')  
                    ->first();

                if ($diskon) {
                    $diskonPersen = $diskon->persen;
                    $potongan = $hargaAsli * ($diskonPersen / 100);
                    $hargaFinal = $hargaAsli - $potongan;
                    $hargaFinal = floor($hargaFinal / 100) * 100;
                }

                $subtotal = $hargaFinal * $item['qty'];

                TransaksiDetail::create([
                    'id_transaksi' => $transaksi->id,
                    'id_menu' => $menu->id,
                    'qty' => $item['qty'],
                    'harga' => $hargaAsli,
                    'diskon_persen' => $diskonPersen,
                    'potongan' => $potongan,
                    'harga_final' => $hargaFinal,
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

    // =======================
    // SISWA: HISTORI TRANSAKSI (+ FILTER BULAN)
    // =======================
    public function getByUser(Request $request)
    {
        $siswa = $request->user()->siswa;

        $query = Transaksi::with(['detail.menu', 'stan'])
            ->where('id_siswa', $siswa->id);

        if ($request->has('bulan') && $request->has('tahun')) {
            $bulan = $request->bulan;  // 1-12
            $tahun = $request->tahun;  // 2026

            $query->whereMonth('created_at', $bulan)
                ->whereYear('created_at', $tahun);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $transaksi = $query->latest()->get();

        $summary = [
            'total_transaksi' => $transaksi->count(),
            'total_pengeluaran' => $transaksi->sum('total_harga'),
        ];

        return response()->json([
            'data' => $transaksi,
            'summary' => $summary
        ]);
    }

    // =======================
    // STAN: SEMUA TRANSAKSI DI STAN 
    // =======================
    public function getByStatus(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'admin_stan') {
            return response()->json([
                'message' => 'Akses ditolak'
            ], 403);
        }

        $query = Transaksi::with(['detail.menu', 'siswa'])
            ->where('id_stan', $user->stan->id);

        // FILTER BY STATUS (optional)
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // FILTER BY BULAN & TAHUN (optional)
        if ($request->has('bulan') && $request->has('tahun')) {
            $bulan = $request->bulan;  // 1-12
            $tahun = $request->tahun;  // 2026

            $query->whereMonth('created_at', $bulan)
                ->whereYear('created_at', $tahun);
        }

        $transaksi = $query->latest()->get();

        $summary = [
            'total_transaksi' => $transaksi->count(),
            'total_pemasukan' => $transaksi->where('status', 'selesai')->sum('total_harga'),
            'pending' => $transaksi->where('status', 'pending')->count(),
            'dibayar' => $transaksi->where('status', 'dibayar')->count(),
            'selesai' => $transaksi->where('status', 'selesai')->count(),
        ];

        return response()->json([
            'data' => $transaksi,
            'summary' => $summary
        ]);
    }

    // =======================
    // DETAIL 1 TRANSAKSI (SISWA & STAN)
    // =======================
    public function detailOrder($id)
    {
        $transaksi = Transaksi::with(['detail.menu', 'siswa', 'stan'])
            ->findOrFail($id);

        return response()->json([
            'data' => $transaksi
        ]);
    }

    // =======================
    // STAN: UPDATE STATUS TRANSAKSI
    // =======================
    public function updateStatus(Request $request, $id)
    {
        $user = $request->user();

        if ($user->role !== 'admin_stan') {
            return response()->json([
                'message' => 'Akses ditolak'
            ], 403);
        }

        $request->validate([
            'status' => 'required|in:dibayar,selesai'
        ]);

        $transaksi = Transaksi::findOrFail($id);

        // Pastikan transaksi milik stan yang login
        if ($transaksi->id_stan !== $user->stan->id) {
            return response()->json([
                'message' => 'Bukan transaksi stan anda'
            ], 403);
        }

        // Validasi alur status
        if ($transaksi->status === 'selesai') {
            return response()->json([
                'message' => 'Transaksi sudah selesai'
            ], 400);
        }

        if ($transaksi->status === 'pending' && $request->status === 'selesai') {
            return response()->json([
                'message' => 'Harus dibayar dulu'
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

    // =======================
    // DAFTAR BULAN YANG ADA TRANSAKSI
    // =======================
    public function getAvailableMonths(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'siswa') {
            $query = Transaksi::where('id_siswa', $user->siswa->id);
        } else {
            $query = Transaksi::where('id_stan', $user->stan->id);
        }

        $months = $query
            ->selectRaw('YEAR(created_at) as tahun, MONTH(created_at) as bulan')
            ->groupBy('tahun', 'bulan')
            ->orderBy('tahun', 'desc')
            ->orderBy('bulan', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'tahun' => $item->tahun,
                    'bulan' => $item->bulan,
                    'label' => Carbon::create($item->tahun, $item->bulan)->isoFormat('MMMM YYYY')
                ];
            });

        return response()->json([
            'data' => $months
        ]);
    }
    // ==========================================
    // REKAP HARI INI
    // ==========================================
    public function rekapHariIni(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'admin_stan') {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        $today = Carbon::today();

        $rekap = Transaksi::where('id_stan', $user->stan->id)
            ->where('status', 'selesai')
            ->whereDate('created_at', $today)
            ->selectRaw('
                COUNT(*) as total_transaksi,
                SUM(total_harga) as total_pemasukan
            ')
            ->first();

        return response()->json([
            'tanggal' => $today->format('Y-m-d'),
            'hari' => $today->isoFormat('dddd, D MMMM YYYY'),
            'total_transaksi' => $rekap->total_transaksi ?? 0,
            'total_pemasukan' => (float) ($rekap->total_pemasukan ?? 0)
        ]);
    }

    // ==========================================
    // REKAP BULAN INI
    // ==========================================
    public function rekapBulanIni(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'admin_stan') {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        $now = Carbon::now();

        $rekap = Transaksi::where('id_stan', $user->stan->id)
            ->where('status', 'selesai')
            ->whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->selectRaw('
                COUNT(*) as total_transaksi,
                SUM(total_harga) as total_pemasukan
            ')
            ->first();

        return response()->json([
            'bulan' => $now->month,
            'tahun' => $now->year,
            'nama_bulan' => $now->isoFormat('MMMM YYYY'),
            'total_transaksi' => $rekap->total_transaksi ?? 0,
            'total_pemasukan' => (float) ($rekap->total_pemasukan ?? 0)
        ]);
    }

    // ==========================================
    // EXPORT EXCEL
    // ==========================================
    public function exportRekapExcel(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'admin_stan') {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        $tahun = $request->query('tahun', date('Y'));
        $bulan = $request->query('bulan');  // Optional

        $namaFile = 'Rekap_Pemasukan_' . $user->stan->nama_stan . '_' . $tahun;

        if ($bulan) {
            $namaBulan = Carbon::create($tahun, $bulan)->isoFormat('MMMM');
            $namaFile .= '_' . $namaBulan;
        }

        $namaFile .= '.xlsx';

        return Excel::download(
            new RekapPemasukanExport($user->stan->id, $tahun, $bulan),  // ✅ BENAR
            $namaFile
        );
    }
}
