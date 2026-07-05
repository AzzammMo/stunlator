<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ReferensiSkorSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize
{
    protected $indikatorConfig;

    public function __construct($indikatorConfig)
    {
        $this->indikatorConfig = $indikatorConfig;
    }

    public function collection()
    {
        $data = [];

        foreach ($this->indikatorConfig as $key => $indikator) {

            switch ($indikator['tipe']) {
                case 'protektif':
                    $aturan = "Skor 0 jika capaian ≥ {$indikator['ambang']}%, Skor 1 jika < {$indikator['ambang']}%";
                    break;

                case 'risiko':
                    $aturan = "Skor 0 jika capaian < {$indikator['ambang']}%, Skor 1 jika ≥ {$indikator['ambang']}%";
                    break;

                case 'risiko_bertingkat':
                    $aturan = "0=<2.5%, 1=2.5-9.9%, 2=10-19.9%, 3=20-29.9%, 4=≥30%";
                    break;

                default:
                    $aturan = "-";
            }

            $data[] = [
                'Indikator' => $indikator['label'],
                'Target' => $indikator['target'],
                'Tipe' => ucfirst(str_replace('_', ' ', $indikator['tipe'])),
                'Aturan Penilaian' => $aturan,
            ];
        }

        return new Collection($data);
    }

    public function headings(): array
    {
        return [
            'Indikator',
            'Target',
            'Tipe',
            'Aturan Penilaian',
        ];
    }

    public function title(): string
    {
        return 'Referensi Skor';
    }
}