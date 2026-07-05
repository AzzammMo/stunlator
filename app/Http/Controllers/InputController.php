<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Province;
use App\Models\Regency;
use App\Models\Input;

class InputController extends Controller
{
    /**
     * Konfigurasi 7 indikator sesuai draft paten.
     * 'ambang'  = nilai batas target (tetap, tidak diinput pengguna)
     * 'tipe'    = 'protektif' (semakin tinggi semakin baik)
     *             'risiko'    (semakin rendah semakin baik, skor biner)
     *             'risiko_bertingkat' (skor bertingkat, khusus stunting)
     */
    private array $indikatorConfig = [
        'stunting' => [
            'label'  => 'Prevalensi stunting',
            'target' => '<20%',
            'tipe'   => 'risiko_bertingkat',
            'ambang' => 20, // dipakai untuk status Tercapai/Belum Tercapai
        ],
        'imd' => [
            'label'  => 'Inisiasi Menyusu Dini (IMD)',
            'target' => '≥80%',
            'tipe'   => 'protektif',
            'ambang' => 80,
        ],
        'kolostrum' => [
            'label'  => 'Pemberian kolostrum',
            'target' => '≥80%',
            'tipe'   => 'protektif',
            'ambang' => 80,
        ],
        'prelakteal' => [
            'label'  => 'Pemberian makanan/minuman prelakteal',
            'target' => '<10%',
            'tipe'   => 'risiko',
            'ambang' => 10,
        ],
        'asi_eksklusif' => [
            'label'  => 'ASI eksklusif',
            'target' => '≥80%',
            'tipe'   => 'protektif',
            'ambang' => 80,
        ],
        'mp_asi' => [
            'label'  => 'MP-ASI tepat waktu',
            'target' => '≥80%',
            'tipe'   => 'protektif',
            'ambang' => 80,
        ],
        'pemantauan' => [
            'label'  => 'Pemantauan pertumbuhan/penimbangan baduta',
            'target' => '≥90%',
            'tipe'   => 'protektif',
            'ambang' => 90,
        ],
    ];

    /**
     * Halaman utama dashboard (satu halaman, tanpa login)
     */
    public function index()
    {
        $provinces = Province::orderBy('name')->get();
        $tahunSekarang = (int) now()->year;
        $tahunList = range($tahunSekarang, $tahunSekarang - 10);

        return view('input.index', [
            'provinces'       => $provinces,
            'tahunList'       => $tahunList,
            'indikatorConfig' => $this->indikatorConfig,
        ]);
    }

    /**
     * Endpoint AJAX: ambil daftar kabupaten/kota berdasarkan province_id
     */
    public function getRegencies($province_id)
    {
        $regencies = Regency::where('province_id', $province_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($regencies);
    }

    /**
     * Skor prevalensi stunting (skor bertingkat 0-4, ambang tetap)
     */
    private function hitungSkorStunting(float $capaian): int
    {
        if ($capaian < 2.5) return 0;
        if ($capaian < 10) return 1;
        if ($capaian < 20) return 2;
        if ($capaian < 30) return 3;
        return 4;
    }

    /**
     * Skor indikator protektif: 0 jika capaian >= ambang, 1 jika < ambang
     */
    private function hitungSkorProtektif(float $capaian, float $ambang): int
    {
        return $capaian >= $ambang ? 0 : 1;
    }

    /**
     * Skor indikator risiko biner (prelakteal): 0 jika capaian < ambang, 1 jika >= ambang
     */
    private function hitungSkorRisiko(float $capaian, float $ambang): int
    {
        return $capaian < $ambang ? 0 : 1;
    }

    /**
     * Status otomatis untuk indikator protektif
     */
    private function statusProtektif(float $capaian, float $ambang): string
    {
        return $capaian >= $ambang ? 'Tercapai' : 'Belum Tercapai';
    }

    /**
     * Status otomatis untuk indikator risiko (stunting & prelakteal):
     * tercapai jika capaian berada DI BAWAH ambang risiko
     */
    private function statusRisiko(float $capaian, float $ambang): string
    {
        return $capaian < $ambang ? 'Tercapai' : 'Belum Tercapai';
    }

    /**
     * Pemetaan kunci indikator -> akhiran nama kolom skor/status di tabel `inputs`.
     * Kolom capaian memakai nama indikator apa adanya (mis. `asi_eksklusif`),
     * sementara kolom skor/status memakai singkatan (mis. `skor_asi`, `status_asi`)
     * sesuai skema migrasi.
     */
    private array $kolomMap = [
        'stunting'      => 'stunting',
        'imd'           => 'imd',
        'kolostrum'     => 'kolostrum',
        'prelakteal'    => 'prelakteal',
        'asi_eksklusif' => 'asi',
        'mp_asi'        => 'mp_asi',
        'pemantauan'    => 'pemantauan',
    ];

    /**
     * Hitung skor, status, skor total, dan kategori untuk satu kabupaten/kota.
     *
     * @param array $capaian ['stunting'=>.., 'imd'=>.., 'kolostrum'=>.., 'prelakteal'=>..,
     *                        'asi_eksklusif'=>.., 'mp_asi'=>.., 'pemantauan'=>..]
     */
    private function hitungSkorWilayah(array $capaian): array
    {
        $detail = [];

        // 1. Stunting - skor bertingkat, status berdasarkan ambang risiko 20%
        $detail['stunting'] = [
            'kolom'   => $this->kolomMap['stunting'],
            'label'   => $this->indikatorConfig['stunting']['label'],
            'target'  => $this->indikatorConfig['stunting']['target'],
            'capaian' => $capaian['stunting'],
            'skor'    => $this->hitungSkorStunting($capaian['stunting']),
            'status'  => $this->statusRisiko($capaian['stunting'], 20),
        ];

        // 2-6. Indikator protektif: IMD, kolostrum, ASI eksklusif, MP-ASI, pemantauan
        foreach (['imd', 'kolostrum', 'asi_eksklusif', 'mp_asi', 'pemantauan'] as $key) {
            $ambang = $this->indikatorConfig[$key]['ambang'];
            $detail[$key] = [
                'kolom'   => $this->kolomMap[$key],
                'label'   => $this->indikatorConfig[$key]['label'],
                'target'  => $this->indikatorConfig[$key]['target'],
                'capaian' => $capaian[$key],
                'skor'    => $this->hitungSkorProtektif($capaian[$key], $ambang),
                'status'  => $this->statusProtektif($capaian[$key], $ambang),
            ];
        }

        // 7. Prelakteal - risiko biner, ambang tetap 10%
        $detail['prelakteal'] = [
            'kolom'   => $this->kolomMap['prelakteal'],
            'label'   => $this->indikatorConfig['prelakteal']['label'],
            'target'  => $this->indikatorConfig['prelakteal']['target'],
            'capaian' => $capaian['prelakteal'],
            'skor'    => $this->hitungSkorRisiko($capaian['prelakteal'], 10),
            'status'  => $this->statusRisiko($capaian['prelakteal'], 10),
        ];

        $skorTotal = collect($detail)->sum('skor'); // rentang 0-10

        if ($skorTotal >= 7) {
            $kategori = 'Tinggi';
        } elseif ($skorTotal >= 4) {
            $kategori = 'Sedang';
        } else {
            $kategori = 'Rendah';
        }

        return [
            'detail'     => $detail,
            'skor_total' => $skorTotal,
            'kategori'   => $kategori,
        ];
    }

    /**
     * Simpan (atau perbarui) data satu kabupaten/kota — tombol "Simpan Kabupaten/Kota".
     * Mengembalikan JSON agar bisa dipakai langsung oleh JS untuk mengisi
     * tabel "Hasil Perhitungan" dan tabel "Rekapitulasi" tanpa reload halaman.
     */
    public function store(Request $request)
    {
        $pesan = [
            'required' => 'Lengkapi seluruh capaian indikator.',
            'numeric'  => 'Nilai capaian harus berupa angka.',
            'min'      => 'Nilai capaian harus berada pada rentang 0 sampai 100.',
            'max'      => 'Nilai capaian harus berada pada rentang 0 sampai 100.',
        ];

        $validated = $request->validate([
            'tahun'               => 'required|integer|min:2000|max:' . ((int) now()->year + 1),
            'province_id'         => 'required|exists:provinces,id',
            'regency_id'          => 'required|exists:regencies,id',
            'stunting'            => 'required|numeric|min:0|max:100',
            'imd'                 => 'required|numeric|min:0|max:100',
            'kolostrum'           => 'required|numeric|min:0|max:100',
            'prelakteal'          => 'required|numeric|min:0|max:100',
            'asi_eksklusif'       => 'required|numeric|min:0|max:100',
            'mp_asi'              => 'required|numeric|min:0|max:100',
            'pemantauan'          => 'required|numeric|min:0|max:100',
            'konfirmasi_perbarui' => 'nullable|boolean',
        ], $pesan);

        // Validasi duplikat: kabupaten/kota tidak boleh tersimpan dua kali
        // untuk tahun dan provinsi yang sama, kecuali pengguna konfirmasi "Perbarui Data".
        $existing = Input::where('tahun', $validated['tahun'])
            ->where('province_id', $validated['province_id'])
            ->where('regency_id', $validated['regency_id'])
            ->first();

        if ($existing && !$request->boolean('konfirmasi_perbarui')) {
            return response()->json([
                'status'  => 'duplikat',
                'message' => 'Data kabupaten/kota ini sudah tersimpan. Apakah ingin diperbarui?',
            ], 409);
        }

        $capaian = [
            'stunting'      => (float) $validated['stunting'],
            'imd'           => (float) $validated['imd'],
            'kolostrum'     => (float) $validated['kolostrum'],
            'prelakteal'    => (float) $validated['prelakteal'],
            'asi_eksklusif' => (float) $validated['asi_eksklusif'],
            'mp_asi'        => (float) $validated['mp_asi'],
            'pemantauan'    => (float) $validated['pemantauan'],
        ];

        $hasil = $this->hitungSkorWilayah($capaian);

        $input = $existing ?? new Input();
        $input->tahun       = $validated['tahun'];
        $input->province_id = $validated['province_id'];
        $input->regency_id  = $validated['regency_id'];

        foreach ($hasil['detail'] as $key => $d) {
            $input->{$key}                     = $d['capaian'];   // kolom capaian: nama indikator apa adanya
            $input->{'skor_' . $d['kolom']}     = $d['skor'];      // kolom skor: sesuai kolomMap
            $input->{'status_' . $d['kolom']}   = $d['status'];    // kolom status: sesuai kolomMap
        }

        $input->skor_total         = $hasil['skor_total'];
        $input->kategori_prioritas = $hasil['kategori'];
        $input->save();

        return response()->json([
            'status'  => 'sukses',
            'message' => $existing
                ? 'Data kabupaten/kota berhasil diperbarui.'
                : 'Data kabupaten/kota berhasil disimpan.',
            'data' => [
                'id'                  => $input->id,
                'kabupaten_kota'      => $input->regency->name ?? null,
                'detail'              => $hasil['detail'],
                'skor_total'          => $hasil['skor_total'],
                'kategori_prioritas'  => $hasil['kategori'],
            ],
        ]);
    }

    /**
     * Rekapitulasi seluruh kabupaten/kota yang sudah disimpan
     * (dipakai untuk mengisi tabel "Rekapitulasi per Kabupaten/Kota")
     */
    public function rekapitulasi(Request $request)
    {
        $query = Input::with(['regency', 'province'])->orderBy('created_at', 'desc');

        if ($request->filled('tahun')) {
            $query->where('tahun', $request->tahun);
        }
        if ($request->filled('province_id')) {
            $query->where('province_id', $request->province_id);
        }

        $data = $query->get()->map(fn ($i) => [
            'id'        => $i->id,
            'tahun'     => $i->tahun,
            'provinsi'  => $i->province->name ?? null,
            'kabupaten' => $i->regency->name ?? null,
            'skor'      => $i->skor_total,
            'kategori'  => $i->kategori_prioritas,
        ]);

        return response()->json($data);
    }

    /**
     * Hapus satu baris data kabupaten/kota dari rekapitulasi
     */
    public function destroy($id)
    {
        Input::findOrFail($id)->delete();

        return response()->json([
            'status'  => 'sukses',
            'message' => 'Data berhasil dihapus.',
        ]);
    }

    /**
     * Ekspor Excel: Sheet 1 Hasil_Perhitungan, Sheet 2 Rekapitulasi, Sheet 3 Referensi_Skor.
     * Membutuhkan package "maatwebsite/excel" (composer require maatwebsite/excel)
     * dan kelas App\Exports\StuntingExport (lihat file terpisah).
     */
    public function exportExcel(Request $request)
    {
        $rekap = Input::with(['regency', 'province'])
            ->when($request->filled('tahun'), fn ($q) => $q->where('tahun', $request->tahun))
            ->when($request->filled('province_id'), fn ($q) => $q->where('province_id', $request->province_id))
            ->orderBy('created_at', 'desc')
            ->get();

        $input = null;

        if ($request->filled('input_id')) {
            $input = Input::with(['regency', 'province'])->find($request->input_id);
        }

        // Fallback: kalau input_id tidak dikirim (mis. tombol Ekspor diklik tanpa
        // pernah klik Simpan Kabupaten/Kota), pakai data tersimpan paling baru
        // supaya sheet "Hasil Perhitungan" tidak kosong.
        if (!$input) {
            $input = $rekap->first();
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StuntingExport($input, $rekap, $this->indikatorConfig),
            'data_prioritas_stunting_' . now()->format('Ymd_His') . '.xlsx'
        );
    }
}