<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapKunjunganRingkasanSheet implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    private int $barisHeaderHarian = 1;

    public function __construct(
        private array $ringkasan,
        private Collection $harian,
        private Carbon $dari,
        private Carbon $sampai,
    ) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function array(): array
    {
        $r = $this->ringkasan;

        $rows = [
            ['Rekap Kunjungan Lapas Kelas III Labuha'],
            ['Periode', $this->dari->format('d-m-Y') . ' s.d. ' . $this->sampai->format('d-m-Y')],
            [],
            ['Total kunjungan', $r['total']],
            ['Pengunjung (NIK unik)', $r['pengunjung_unik']],
            ['Menunggu', $r['menunggu']],
            ['Disetujui', $r['disetujui']],
            ['Selesai', $r['selesai']],
            ['Ditolak', $r['ditolak']],
            ['Dibuat lewat akun pengunjung', $r['dari_akun']],
            [],
        ];

        $this->barisHeaderHarian = count($rows) + 1;
        $rows[] = ['Tanggal', 'Total', 'Menunggu', 'Disetujui', 'Selesai', 'Ditolak'];

        foreach ($this->harian as $h) {
            $rows[] = [
                Carbon::parse($h->tanggal)->format('d-m-Y'),
                (int) $h->total, (int) $h->menunggu, (int) $h->disetujui, (int) $h->selesai, (int) $h->ditolak,
            ];
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return ['A' => 34, 'B' => 24, 'C' => 12, 'D' => 12, 'E' => 12, 'F' => 12];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            $this->barisHeaderHarian => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '343A40']],
            ],
        ];
    }
}