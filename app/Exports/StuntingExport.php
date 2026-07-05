<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StuntingExport implements WithMultipleSheets
{
    protected $hasilAktif;
    protected $rekap;
    protected $indikatorConfig;

    public function __construct($hasilAktif, $rekap, $indikatorConfig)
    {
        $this->hasilAktif = $hasilAktif;
        $this->rekap = $rekap;
        $this->indikatorConfig = $indikatorConfig;
    }

    public function sheets(): array
    {
        return [
            new HasilPerhitunganSheet(
                $this->hasilAktif,
                $this->indikatorConfig,
                $this->rekap
            ),

            new RekapitulasiSheet(
                $this->rekap
            ),

            new ReferensiSkorSheet(
                $this->indikatorConfig
            ),
        ];
    }
}