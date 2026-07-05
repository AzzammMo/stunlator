<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class RekapitulasiSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    protected $rekap;

    public function __construct($rekap)
    {
        $this->rekap = $rekap;
    }

    public function headings(): array
    {
        return [
            'No',
            'Tahun',
            'Provinsi',
            'Kabupaten/Kota',
            'Stunting (%)',
            'IMD (%)',
            'Kolostrum (%)',
            'Prelakteal (%)',
            'ASI Eksklusif (%)',
            'MP-ASI (%)',
            'Pemantauan (%)',
            'Skor Total',
            'Kategori Prioritas',
        ];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->rekap as $index => $item) {
            $rows[] = [
                $index + 1,
                $item->tahun,
                $item->province->name ?? '-',
                $item->regency->name ?? '-',

                $item->stunting,
                $item->imd,
                $item->kolostrum,
                $item->prelakteal,
                $item->asi_eksklusif,
                $item->mp_asi,
                $item->pemantauan,

                $item->skor_total,
                $item->kategori_prioritas,
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Rekapitulasi';
    }
}