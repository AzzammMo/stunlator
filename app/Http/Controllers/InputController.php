<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response; 
use App\Models\Province;
use App\Models\Regency;
use App\Models\Input;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class InputController extends Controller
{
    /**
     * Halaman input utama.
     */
    public function index()
    {
        // Ambil provinsi Kalimantan Tengah (id = 1)
        $province = Province::where('name', 'Kalimantan Tengah')->first();

        // Ambil semua kabupaten/kota dalam provinsi itu
        $regencies = Regency::where('province_id', $province->id)->get();

        return view('input.index', compact('province', 'regencies'));
    }

    /**
     * Simpan data inputan dan hitung skor
     */
 public function store(Request $request)
{
    $batchCode = now()->format('Ymd_His');

    // Validasi semua input (boleh kosong, tapi jika diisi harus angka)
    $request->validate([
        'stunting.*'      => 'nullable|numeric|min:0',
        'prelakteal.*'    => 'nullable|numeric|min:0',
        'asi_eksklusif.*' => 'nullable|numeric|min:0|max:100',
        'mp_asi.*'        => 'nullable|numeric|min:0|max:100',
        'pemantauan.*'    => 'nullable|numeric|min:0|max:100',
        'target_stunting.*'      => 'nullable|numeric|min:0|max:100',
        'target_prelakteal.*'    => 'nullable|numeric|min:0|max:100',
        'target_asi.*'           => 'nullable|numeric|min:0|max:100',
        'target_mp_asi.*'        => 'nullable|numeric|min:0|max:100',
        'target_pemantauan.*'    => 'nullable|numeric|min:0|max:100',
    ]);

    foreach ($request->stunting as $regency_id => $value) {
        $input = new Input();
        $input->batch_code = $batchCode;
        $input->regency_id = $regency_id;

        // Ambil nilai manual & target (null jika kosong)
        $stunting = $value !== null ? floatval($value) : null;
        $target_stunting = $request->target_stunting[$regency_id] !== null ? floatval($request->target_stunting[$regency_id]) : null;

        $prelakteal = $request->prelakteal[$regency_id] !== null ? floatval($request->prelakteal[$regency_id]) : null;
        $target_prelakteal = $request->target_prelakteal[$regency_id] !== null ? floatval($request->target_prelakteal[$regency_id]) : null;

        $asi_eksklusif = $request->asi_eksklusif[$regency_id] !== null ? floatval($request->asi_eksklusif[$regency_id]) : null;
        $target_asi = $request->target_asi[$regency_id] !== null ? floatval($request->target_asi[$regency_id]) : null;

        $mp_asi = $request->mp_asi[$regency_id] !== null ? floatval($request->mp_asi[$regency_id]) : null;
        $target_mp_asi = $request->target_mp_asi[$regency_id] !== null ? floatval($request->target_mp_asi[$regency_id]) : null;

        $pemantauan = $request->pemantauan[$regency_id] !== null ? floatval($request->pemantauan[$regency_id]) : null;
        $target_pemantauan = $request->target_pemantauan[$regency_id] !== null ? floatval($request->target_pemantauan[$regency_id]) : null;

        // Simpan semua
        $input->stunting = $stunting;
        $input->prelakteal = $prelakteal;
        $input->asi_eksklusif = $asi_eksklusif;
        $input->mp_asi = $mp_asi;
        $input->pemantauan = $pemantauan;

        $input->target_stunting = $target_stunting;
        $input->target_prelakteal = $target_prelakteal;
        $input->target_asi = $target_asi;
        $input->target_mp_asi = $target_mp_asi;
        $input->target_pemantauan = $target_pemantauan;

        // Hitung skor dibanding target
        $input->skor_stunting = ($stunting !== null && $target_stunting !== null)
            ? ($stunting < $target_stunting ? 1 : ($stunting <= $target_stunting * 1.5 ? 2 : 3))
            : null;

        $input->skor_prelakteal = ($prelakteal !== null && $target_prelakteal !== null)
            ? ($prelakteal < $target_prelakteal ? 0 : 1)
            : null;

        $input->skor_asi = ($asi_eksklusif !== null && $target_asi !== null)
            ? ($asi_eksklusif >= $target_asi ? 0 : 1)
            : null;

        $input->skor_mp_asi = ($mp_asi !== null && $target_mp_asi !== null)
            ? ($mp_asi >= $target_mp_asi ? 0 : 1)
            : null;

        $input->skor_pemantauan = ($pemantauan !== null && $target_pemantauan !== null)
            ? ($pemantauan >= $target_pemantauan ? 0 : 1)
            : null;

        // Total skor
        $scores = [
            $input->skor_stunting,
            $input->skor_prelakteal,
            $input->skor_asi,
            $input->skor_mp_asi,
            $input->skor_pemantauan
        ];
        $input->skor_total = collect($scores)->filter()->sum(); 

        // Kategori prioritas
        if ($input->skor_total !== null) {
            if ($input->skor_total >= 7) $input->kategori_prioritas = 'Prioritas Tinggi';
            elseif ($input->skor_total >= 4) $input->kategori_prioritas = 'Prioritas Sedang';
            else $input->kategori_prioritas = 'Prioritas Rendah';
        } else {
            $input->kategori_prioritas = null;
        }

        $input->save();
    }

    return redirect()->route('input.riwayat')
        ->with('success', 'Data berhasil disimpan!');
}


public function riwayat(Request $request)
{
    // Ambil semua batch_code unik terbaru dulu
    $batchCodes = Input::orderBy('created_at', 'desc')
        ->pluck('batch_code')
        ->unique()
        ->values()
        ->all();

    // Pagination setup
    $perPage = 5;
    $page = LengthAwarePaginator::resolveCurrentPage();

    $paginatedBatchCodes = array_slice($batchCodes, ($page - 1) * $perPage, $perPage);

    // Ambil input per batch_code yang ada di halaman ini
    $batches = collect();
    foreach ($paginatedBatchCodes as $batchCode) {
        $batches[$batchCode] = Input::with('regency')
            ->where('batch_code', $batchCode)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    // Buat paginator
    $paginator = new LengthAwarePaginator(
        $batches,
        count($batchCodes),
        $perPage,
        $page,
        ['path' => $request->url(), 'query' => $request->query()]
    );

    return view('input.riwayat', [
        'batches' => $paginator
    ]);
}

public function destroyBatch($batch_code)
{
    // Hapus semua input dengan batch_code tersebut
    Input::where('batch_code', $batch_code)->delete();

    return redirect()->route('input.riwayat')
                     ->with('success', 'Seluruh data batch berhasil dihapus.');
}

public function heatmap($batch_code)
{
    $inputs = Input::with('regency')
        ->where('batch_code', $batch_code)
        ->get();

    if ($inputs->isEmpty()) {
        return redirect()->back()->with('error', 'Data tidak ditemukan untuk batch ini.');
    }

    // Format data untuk JavaScript
    $heatmapData = $inputs->map(function ($item) {
        return [
            'name' => $item->regency->name,
            'lat' => $item->regency->latitude,
            'lng' => $item->regency->longitude,
            'kategori' => $item->kategori_prioritas,
            'skor_total' => $item->skor_total
        ];
    });

    return view('input.heatmap', [
        'batch_code' => $batch_code,
        'heatmapData' => $heatmapData
    ]);
}



    /**
     * Ekspor CSV berdasarkan batch_code
     */
    public function exportCsv($batch_code)
    {
        $inputs = Input::with('regency')
            ->where('batch_code', $batch_code)
            ->get();

        if ($inputs->isEmpty()) {
            return redirect()->back()
                ->with('error', 'Data tidak ditemukan untuk batch ini.');
        }

        // Nama file
        $fileName = 'data_gizi_kalteng_' . $batch_code . '.csv';

        // Header CSV
        $headers = [
            'Kabupaten/Kota',
            'Stunting (%)',
            'Skor Stunting',
            'Prelakteal (%)',
            'Skor Prelakteal',
            'ASI Eksklusif (%)',
            'Skor ASI',
            'MP-ASI (%)',
            'Skor MP-ASI',
            'Pemantauan (%)',
            'Skor Pemantauan',
            'Skor Total',
            'Kategori Prioritas',
        ];

        // Isi CSV
        $rows = [];
        foreach ($inputs as $data) {
            $rows[] = [
                $data->regency->name ?? 'Tidak diketahui', // ✅ jaga jika regency null
                $data->stunting,
                $data->skor_stunting,
                $data->prelakteal,
                $data->skor_prelakteal,
                $data->asi_eksklusif,
                $data->skor_asi,
                $data->mp_asi,
                $data->skor_mp_asi,
                $data->pemantauan,
                $data->skor_pemantauan,
                $data->skor_total,
                $data->kategori_prioritas,
            ];
        }

        // Tulis CSV ke output stream
        $callback = function () use ($headers, $rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            foreach ($rows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        // Kembalikan response CSV
        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }
}
