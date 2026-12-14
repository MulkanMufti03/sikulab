<?php

namespace App\Exports;

use App\Models\Kunjungan;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapKunjunganDetailSheet extends DefaultValueBinder implements
    FromQuery, WithHeadings, WithMapping, WithTitle, ShouldAutoSize, WithStyles, WithCustomValueBinder
{
    private int $no = 0;

    /** Kolom yang harus selalu teks: F = NIK, G = No. HP, J = No. Registrasi. */
    private const KOLOM_TEKS = ['F', 'G', 'J'];

    public function __construct(private Builder $query) {}

    public function query()
    {
        return $this->query;   // sudah berisi filter, eager load, dan urutan
    }

    public function title(): string
    {
        return 'Kunjungan';
    }

    public function headings(): array
    {
        return [
            'No', 'Kode', 'Tanggal', 'Jam', 'Nama Pengunjung', 'NIK', 'No. HP', 'Hubungan',
            'Narapidana', 'No. Registrasi', 'Status', 'Sumber', 'Waktu Masuk', 'Waktu Keluar',
            'Alasan Penolakan',
        ];
    }

    /** @param Kunjungan $k */
    public function map($k): array
    {
        return [
            ++$this->no,
            $k->kode,
            $k->tanggal_kunjungan->format('d-m-Y'),
            $k->jadwal?->jam_kunjungan,
            $k->nama,
            $k->nik,
            $k->no_hp,
            $k->hubungan,
            $k->napidana?->nama_lengkap,
            $k->napidana?->no_registrasi,
            ucfirst($k->status),
            $k->pengunjung_id ? 'Akun pengunjung' : 'Pendaftaran publik',
            $k->waktu_masuk?->format('d-m-Y H:i'),
            $k->waktu_keluar?->format('d-m-Y H:i'),
            $k->alasan_penolakan,
        ];
    }

    /**
     * - NIK/HP/No. Registrasi dipaksa teks (agar tidak jadi 1,23E+15 dan nol di depan tidak hilang)
     * - teks berawalan "=" tidak dijalankan sebagai rumus (cegah formula injection)
     */
    public function bindValue(Cell $cell, $value): bool
    {
        $teks = $cell->getRow() > 1 && in_array($cell->getColumn(), self::KOLOM_TEKS, true);

        if ($value !== null && ($teks || (is_string($value) && str_starts_with($value, '=')))) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:O' . max(1, $sheet->getHighestRow()));

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '343A40']],
            ],
        ];
    }
}