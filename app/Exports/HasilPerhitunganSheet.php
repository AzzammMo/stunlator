<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Posisi baris pada sheet ini TETAP (fixed) untuk bagian Hasil Perhitungan
 * karena selalu 7 indikator, dan MENGIKUTI konstanta di bawah untuk bagian
 * Rekapitulasi (jumlah barisnya dinamis, dihitung dari BARIS_HEADER_REKAP).
 *
 * Baris 1-2  : Judul & subjudul (merge A:F)
 * Baris 3    : kosong
 * Baris 4-6  : Tahun / Provinsi / Kabupaten-Kota
 * Baris 7    : kosong
 * Baris 8    : label "Hasil Perhitungan"
 * Baris 9    : header tabel (No, Indikator, Target Program, Capaian(%), Skor, Status)
 * Baris 10-16: 7 baris data indikator
 * Baris 17   : kosong
 * Baris 18   : Total Skor      (nilai di kolom E / "Skor")
 * Baris 19   : Kategori Prioritas (nilai di kolom F / "Status")
 * Baris 20-21: kosong
 * Baris 22   : judul "Rekapitulasi per Kabupaten/Kota"
 * Baris 23   : header tabel rekap (No, Kabupaten, Skor, Kategori)
 * Baris 24+  : data rekap (dinamis)
 */
class HasilPerhitunganSheet implements FromArray, WithTitle, WithEvents
{
    protected $input;
    protected $indikatorConfig;
    protected $rekap;

    private const BARIS_HEADER_INDIKATOR = 9;
    private const BARIS_DATA_AWAL        = 10;
    private const BARIS_DATA_AKHIR       = 16;
    private const BARIS_TOTAL_SKOR       = 18;
    private const BARIS_KATEGORI         = 19;
    private const BARIS_JUDUL_REKAP      = 22;
    private const BARIS_HEADER_REKAP     = 23;
    private const BARIS_DATA_REKAP_AWAL  = 24;

    public function __construct($input, $indikatorConfig, $rekap = null)
    {
        $this->input = $input;
        $this->indikatorConfig = $indikatorConfig;
        $this->rekap = $rekap ?? new Collection();
    }

    public function array(): array
    {
        if (!$this->input) {
            return [];
        }

        $rows = [
            ['Dashboard Prioritas Wilayah Penanganan Stunting'],               // 1
            ['Berbasis Skor Kesenjangan Indikator Pascakelahiran'],            // 2
            [null],                                                             // 3 (kosong; pakai [null] bukan [] supaya tidak dilewati)
            ['Tahun', $this->input->tahun],                                    // 4
            ['Provinsi', $this->input->province->name],                       // 5
            ['Kabupaten/Kota', $this->input->regency->name],                  // 6
            [null],                                                             // 7 (kosong)
            ['Hasil Perhitungan'],                                             // 8
            ['No', 'Indikator', 'Target Program', 'Capaian (%)', 'Skor', 'Status'], // 9 (BARIS_HEADER_INDIKATOR)
        ];

        $urutanIndikator = ['stunting', 'imd', 'kolostrum', 'prelakteal', 'asi_eksklusif', 'mp_asi', 'pemantauan'];
        $kolomSkorStatus = [
            'stunting'      => ['skor_stunting', 'status_stunting'],
            'imd'           => ['skor_imd', 'status_imd'],
            'kolostrum'     => ['skor_kolostrum', 'status_kolostrum'],
            'prelakteal'    => ['skor_prelakteal', 'status_prelakteal'],
            'asi_eksklusif' => ['skor_asi', 'status_asi'],
            'mp_asi'        => ['skor_mp_asi', 'status_mp_asi'],
            'pemantauan'    => ['skor_pemantauan', 'status_pemantauan'],
        ];

        $no = 1;
        foreach ($urutanIndikator as $key) {                                   // baris 10-16 (BARIS_DATA_AWAL..AKHIR)
            [$kolomSkor, $kolomStatus] = $kolomSkorStatus[$key];
            $rows[] = [
                $no++,
                $this->indikatorConfig[$key]['label'],
                $this->indikatorConfig[$key]['target'],
                $this->input->{$key},
                $this->input->{$kolomSkor},
                $this->input->{$kolomStatus},
            ];
        }

        $rows[] = [null];                                                                    // 17 (kosong)
        $rows[] = ['Total Skor', '', '', '', $this->input->skor_total];                       // 18 (BARIS_TOTAL_SKOR) -> nilai di kolom E
        $rows[] = ['Kategori Prioritas', '', '', '', '', $this->input->kategori_prioritas];    // 19 (BARIS_KATEGORI)   -> nilai di kolom F
        $rows[] = [null];                                                                      // 20 (kosong)
        $rows[] = [null];                                                                      // 21 (kosong)
        $rows[] = ['Rekapitulasi per Kabupaten/Kota'];                                          // 22 (BARIS_JUDUL_REKAP)
        $rows[] = ['No', 'Kabupaten', 'Skor', 'Kategori'];                                      // 23 (BARIS_HEADER_REKAP)

        if ($this->rekap->isEmpty()) {                                                          // 24+ (BARIS_DATA_REKAP_AWAL)
            $rows[] = ['-', 'Belum ada data tersimpan', '-', '-'];
        } else {
            $noRekap = 1;
            foreach ($this->rekap as $item) {
                $rows[] = [
                    $noRekap++,
                    $item->regency->name ?? '-',
                    $item->skor_total,
                    $item->kategori_prioritas,
                ];
            }
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Hasil Perhitungan';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet;

                // Lebar kolom manual (bukan auto-size, supaya tidak terpengaruh
                // lebar teks judul yang di-merge di A1:F1)
                $sheet->getColumnDimension('A')->setWidth(6);   // No
                $sheet->getColumnDimension('B')->setWidth(42);  // Indikator / Kabupaten
                $sheet->getColumnDimension('C')->setWidth(16);  // Target Program / Skor (rekap)
                $sheet->getColumnDimension('D')->setWidth(14);  // Capaian (%) / Kategori (rekap)
                $sheet->getColumnDimension('E')->setWidth(10);  // Skor
                $sheet->getColumnDimension('F')->setWidth(18);  // Status

                // Judul
                $sheet->mergeCells('A1:F1');
                $sheet->mergeCells('A2:F2');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(20);
                $sheet->getStyle('A2')->getFont()->setSize(13);
                $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // ===== Tabel Hasil Perhitungan =====
                $baris9  = self::BARIS_HEADER_INDIKATOR;
                $baris10 = self::BARIS_DATA_AWAL;
                $baris16 = self::BARIS_DATA_AKHIR;

                $sheet->getStyle("A{$baris9}:F{$baris9}")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F81BD']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle("B{$baris9}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle("A{$baris10}:A{$baris16}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$baris10}:B{$baris16}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C{$baris10}:F{$baris16}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Format satu desimal untuk kolom Capaian (%)
                $sheet->getStyle("D{$baris10}:D{$baris16}")->getNumberFormat()->setFormatCode('0.0');

                $sheet->getStyle("A{$baris9}:F{$baris16}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // Warna Status per indikator: hijau = Tercapai, merah = Belum Tercapai
                for ($i = $baris10; $i <= $baris16; $i++) {
                    $status = $sheet->getCell('F' . $i)->getValue();
                    $warna = ($status === 'Tercapai') ? '008000' : 'FF0000';
                    $sheet->getStyle('F' . $i)->getFont()->getColor()->setRGB($warna);
                }

                // Total Skor (baris 18, nilai di kolom E) & Kategori Prioritas (baris 19, nilai di kolom F)
                $barisTotal    = self::BARIS_TOTAL_SKOR;
                $barisKategori = self::BARIS_KATEGORI;

                $sheet->getStyle("A{$barisTotal}:F{$barisKategori}")->getFont()->setBold(true);
                $sheet->getStyle("E{$barisTotal}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$barisKategori}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $kategori = $sheet->getCell("F{$barisKategori}")->getValue();
                $warnaKategori = match ($kategori) {
                    'Tinggi' => 'FF0000',
                    'Sedang' => 'E67E00',
                    'Rendah' => '008000',
                    default  => '000000',
                };
                $sheet->getStyle("F{$barisKategori}")->getFont()->getColor()->setRGB($warnaKategori);

                // ===== Tabel Rekapitulasi per Kabupaten/Kota =====
                $barisJudulRekap  = self::BARIS_JUDUL_REKAP;
                $barisHeaderRekap = self::BARIS_HEADER_REKAP;
                $barisDataAwal    = self::BARIS_DATA_REKAP_AWAL;

                $sheet->getStyle("A{$barisJudulRekap}")->getFont()->setBold(true)->setSize(13);

                $sheet->getStyle("A{$barisHeaderRekap}:D{$barisHeaderRekap}")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F81BD']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle("B{$barisHeaderRekap}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $jumlahBarisRekap = max($this->rekap->count(), 1);
                $barisAkhirRekap  = $barisHeaderRekap + $jumlahBarisRekap;

                $sheet->getStyle("A{$barisHeaderRekap}:D{$barisAkhirRekap}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                for ($i = $barisDataAwal; $i <= $barisAkhirRekap; $i++) {
                    $kategoriRekap = $sheet->getCell('D' . $i)->getValue();
                    $warna = match ($kategoriRekap) {
                        'Tinggi' => 'FF0000',
                        'Sedang' => 'E67E00',
                        'Rendah' => '008000',
                        default  => '000000',
                    };
                    $sheet->getStyle('D' . $i)->getFont()->getColor()->setRGB($warna);
                }

                $sheet->getStyle("A{$barisDataAwal}:A{$barisAkhirRekap}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$barisDataAwal}:B{$barisAkhirRekap}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C{$barisDataAwal}:D{$barisAkhirRekap}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            },
        ];
    }
}