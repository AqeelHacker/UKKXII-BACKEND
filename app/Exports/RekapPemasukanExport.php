<?php

namespace App\Exports;

use App\Models\Transaksi;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Carbon\Carbon;

class RekapPemasukanExport implements WithMultipleSheets
{
    protected $stanId;
    protected $tahun;
    protected $bulan;

    public function __construct($stanId, $tahun, $bulan = null)
    {
        $this->stanId = $stanId;
        $this->tahun = $tahun;
        $this->bulan = $bulan;
    }

    public function sheets(): array
    {
        $sheets = [];

        // Sheet 1: Rekap Bulanan (12 bulan)
        $sheets[] = new RekapBulananSheet($this->stanId, $this->tahun);

        // Sheet 2: Rekap Harian (jika bulan dipilih)
        if ($this->bulan) {
            $sheets[] = new RekapHarianSheet($this->stanId, $this->tahun, $this->bulan);
        }

        // Sheet 3: Detail Transaksi (opsional)
        $sheets[] = new DetailTransaksiSheet($this->stanId, $this->tahun, $this->bulan);

        return $sheets;
    }
}

// ==========================================
// SHEET 1: REKAP BULANAN (12 BULAN)
// ==========================================
class RekapBulananSheet implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $stanId;
    protected $tahun;

    public function __construct($stanId, $tahun)
    {
        $this->stanId = $stanId;
        $this->tahun = $tahun;
    }

    public function collection()
    {
        return Transaksi::where('id_stan', $this->stanId)
            ->where('status', 'selesai')
            ->whereYear('created_at', $this->tahun)
            ->selectRaw('
                MONTH(created_at) as bulan,
                COUNT(*) as total_transaksi,
                SUM(total_harga) as total_pemasukan
            ')
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Bulan',
            'Total Transaksi',
            'Total Pemasukan (Rp)',
        ];
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        $namaBulan = Carbon::create($this->tahun, $row->bulan)->isoFormat('MMMM YYYY');

        return [
            $no,
            $namaBulan,
            $row->total_transaksi,
            number_format($row->total_pemasukan, 0, ',', '.'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],  // Header bold
        ];
    }

    public function title(): string
    {
        return 'Rekap Bulanan ' . $this->tahun;
    }
}

// ==========================================
// SHEET 2: REKAP HARIAN DALAM 1 BULAN
// ==========================================
class RekapHarianSheet implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $stanId;
    protected $tahun;
    protected $bulan;

    public function __construct($stanId, $tahun, $bulan)
    {
        $this->stanId = $stanId;
        $this->tahun = $tahun;
        $this->bulan = $bulan;
    }

    public function collection()
    {
        return Transaksi::where('id_stan', $this->stanId)
            ->where('status', 'selesai')
            ->whereYear('created_at', $this->tahun)
            ->whereMonth('created_at', $this->bulan)
            ->selectRaw('
                DATE(created_at) as tanggal,
                COUNT(*) as total_transaksi,
                SUM(total_harga) as total_pemasukan
            ')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'Hari',
            'Total Transaksi',
            'Total Pemasukan (Rp)',
        ];
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        $tanggal = Carbon::parse($row->tanggal);

        return [
            $no,
            $tanggal->format('d/m/Y'),
            $tanggal->isoFormat('dddd'),  // Senin, Selasa, dst
            $row->total_transaksi,
            number_format($row->total_pemasukan, 0, ',', '.'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        $namaBulan = Carbon::create($this->tahun, $this->bulan)->isoFormat('MMMM YYYY');
        return 'Rekap Harian ' . $namaBulan;
    }
}

// ==========================================
// SHEET 3: DETAIL TRANSAKSI
// ==========================================
class DetailTransaksiSheet implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $stanId;
    protected $tahun;
    protected $bulan;

    public function __construct($stanId, $tahun, $bulan = null)
    {
        $this->stanId = $stanId;
        $this->tahun = $tahun;
        $this->bulan = $bulan;
    }

    public function collection()
    {
        $query = Transaksi::with(['siswa', 'detail.menu'])
            ->where('id_stan', $this->stanId)
            ->where('status', 'selesai')
            ->whereYear('created_at', $this->tahun);

        if ($this->bulan) {
            $query->whereMonth('created_at', $this->bulan);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'Waktu',
            'Nama Siswa',
            'Jumlah Item',
            'Total Harga (Rp)',
            'Status',
        ];
    }

    public function map($transaksi): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            Carbon::parse($transaksi->created_at)->format('d/m/Y'),
            Carbon::parse($transaksi->created_at)->format('H:i'),
            $transaksi->siswa->nama_siswa ?? '-',
            $transaksi->detail->count(),
            number_format($transaksi->total_harga, 0, ',', '.'),
            strtoupper($transaksi->status),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        if ($this->bulan) {
            $namaBulan = Carbon::create($this->tahun, $this->bulan)->isoFormat('MMMM YYYY');
            return 'Detail Transaksi ' . $namaBulan;
        }
        return 'Detail Transaksi ' . $this->tahun;
    }
}