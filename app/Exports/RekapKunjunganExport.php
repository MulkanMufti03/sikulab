<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * File Excel rekap kunjungan: sheet "Kunjungan" (detail) + sheet "Ringkasan".
 */
class RekapKunjunganExport implements WithMultipleSheets
{
    public function __construct(
        private Builder $query,
        private array $ringkasan,
        private Collection $harian,
        private Carbon $dari,
        private Carbon $sampai,
    ) {}

    public function sheets(): array
    {
        return [
            new RekapKunjunganDetailSheet($this->query),
            new RekapKunjunganRingkasanSheet($this->ringkasan, $this->harian, $this->dari, $this->sampai),
        ];
    }
}