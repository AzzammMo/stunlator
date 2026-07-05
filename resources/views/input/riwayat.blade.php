@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-blue-100 p-8">
    <div class="max-w-6xl mx-auto bg-white rounded-3xl shadow-xl p-8 border border-blue-100 transition-all duration-300">

        {{-- Header --}}
        <div class="flex flex-col items-center text-center mb-8">
            <h1 class="text-3xl md:text-4xl font-extrabold text-blue-700 flex items-center justify-center gap-3">
                <i class="fa-solid fa-clock-rotate-left animate-spin-slow text-blue-600"></i>
                Riwayat Input Data Gizi 
            </h1>
            <p class="text-gray-500 mt-2">Berikut riwayat batch data yang pernah diinputkan</p>
        </div>

        {{-- Pencarian batch --}}
        <div class="flex justify-between items-center mb-6 flex-col md:flex-row gap-3">
            <input type="text" id="searchBatch" 
                   placeholder="🔍 Cari berdasarkan kode batch..." 
                   class="w-full md:w-1/2 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition">

            <a href="{{ route('input.index') }}" 
               class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700 transition flex items-center gap-2 shadow">
                <i class="fa-solid fa-plus-circle"></i> Tambah Data Baru
            </a>
        </div>

        {{-- Daftar batch --}}
        @forelse ($batches as $batchCode => $batchInputs)
            @php
                $batchInputs = collect($batchInputs);
                $first = $batchInputs->first();
                // Ambil nama provinsi dari salah satu regency
                $provinceName = $first->regency->province->name ?? 'Tidak diketahui';
            @endphp

            <div class="batch-card bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 rounded-2xl p-6 mb-8 shadow-md transition hover:shadow-lg hover:-translate-y-1 duration-300"
                 data-batch="{{ strtolower($batchCode) }}">
                <div class="flex flex-col md:flex-row md:justify-between gap-4 md:items-center">
                    <div>
                        <h2 class="text-xl font-bold text-blue-800 flex items-center gap-2">
                            <i class="fa-solid fa-calendar-days text-blue-500"></i>
                            Tanggal Input:
                            <span class="font-semibold text-gray-800 local-time" data-time="{{ $first->created_at }}">
                                {{ $first->created_at }}
                            </span>
                        </h2>
                        <p class="text-gray-500 text-sm mt-1 flex items-center gap-2">
                            <i class="fa-solid fa-hashtag text-gray-400"></i>
                            Batch Code: <span class="font-mono text-blue-700">{{ $batchCode }}</span>
                        </p>
                        <p class="text-gray-500 text-sm flex items-center gap-2 mt-1">
                            <i class="fa-solid fa-map-marker-alt text-gray-400"></i>
                            Provinsi: <span class="font-semibold text-blue-700">{{ $provinceName }}</span>
                        </p>
                        <p class="text-gray-500 text-sm flex items-center gap-2 mt-1">
                            <i class="fa-solid fa-database text-gray-400"></i>
                            Jumlah Data: <span class="font-semibold text-blue-700">{{ $batchInputs->count() }}</span>
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2 justify-end">
                        <button class="toggleTable bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition flex items-center gap-2 shadow-sm" data-batch="{{ $batchCode }}">
                            <i class="fa-solid fa-table"></i> Lihat Data
                        </button>
                        <a href="{{ route('input.exportCsv', ['batch_code' => $batchCode]) }}" 
                           class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 transition flex items-center gap-2 shadow-sm">
                            <i class="fa-solid fa-file-csv"></i> Simpan CSV
                        </a>
                        <form action="{{ route('input.destroyBatch', ['batch_code' => $batchCode]) }}" method="POST" class="inline-block deleteBatchForm">
                            @csrf
                            @method('DELETE')
                            <button type="button" 
                                    class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 transition flex items-center gap-2 deleteBatchBtn shadow-sm" 
                                    data-batch="{{ $batchCode }}">
                                <i class="fa-solid fa-trash"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Tabel Data --}}
                <div class="hidden mt-5" id="table-{{ $batchCode }}">
                    <div class="overflow-x-auto border border-gray-300 rounded-lg shadow-sm">
                        <table class="min-w-full text-sm text-gray-800">
                            <thead class="bg-blue-700 text-white uppercase">
                                <tr>
                                    <th class="px-3 py-2 text-left">Kabupaten/Kota</th>
                                    <th class="px-3 py-2 text-center">Stunting (%)</th>
                                    <th class="px-3 py-2 text-center">Skor Stunting</th>
                                    <th class="px-3 py-2 text-center">Prelakteal (%)</th>
                                    <th class="px-3 py-2 text-center">Skor Prelakteal</th>
                                    <th class="px-3 py-2 text-center">ASI Eksklusif (%)</th>
                                    <th class="px-3 py-2 text-center">Skor ASI</th>
                                    <th class="px-3 py-2 text-center">MP-ASI (%)</th>
                                    <th class="px-3 py-2 text-center">Skor MP-ASI</th>
                                    <th class="px-3 py-2 text-center">Pemantauan (%)</th>
                                    <th class="px-3 py-2 text-center">Skor Pemantauan</th>
                                    <th class="px-3 py-2 text-center">Skor Total</th>
                                    <th class="px-3 py-2 text-center">Kategori</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($batchInputs as $data)
                                    <tr class="{{ $loop->odd ? 'bg-blue-50' : 'bg-gray-50' }} hover:bg-blue-100 border-b transition">
                                        <td class="px-3 py-2 font-semibold">{{ $data->regency->name ?? 'Tidak diketahui' }}</td>
                                        <td class="px-3 py-2 text-center">{{ $data->stunting }}</td>
                                        <td class="px-3 py-2 text-center font-medium">{{ $data->skor_stunting }}</td>
                                        <td class="px-3 py-2 text-center">{{ $data->prelakteal }}</td>
                                        <td class="px-3 py-2 text-center font-medium">{{ $data->skor_prelakteal }}</td>
                                        <td class="px-3 py-2 text-center">{{ $data->asi_eksklusif }}</td>
                                        <td class="px-3 py-2 text-center font-medium">{{ $data->skor_asi }}</td>
                                        <td class="px-3 py-2 text-center">{{ $data->mp_asi }}</td>
                                        <td class="px-3 py-2 text-center font-medium">{{ $data->skor_mp_asi }}</td>
                                        <td class="px-3 py-2 text-center">{{ $data->pemantauan }}</td>
                                        <td class="px-3 py-2 text-center font-medium">{{ $data->skor_pemantauan }}</td>
                                        <td class="px-3 py-2 text-center font-bold text-blue-700">{{ $data->skor_total }}</td>
                                        <td class="px-3 py-2 text-center">
                                            @if ($data->kategori_prioritas == 'Prioritas Tinggi')
                                                <span class="bg-red-500 text-white px-3 py-1 rounded-full text-xs font-semibold shadow">Tinggi</span>
                                            @elseif ($data->kategori_prioritas == 'Prioritas Sedang')
                                                <span class="bg-yellow-400 text-black px-3 py-1 rounded-full text-xs font-semibold shadow">Sedang</span>
                                            @else
                                                <span class="bg-green-500 text-white px-3 py-1 rounded-full text-xs font-semibold shadow">Rendah</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center text-gray-600 mt-20">
                <i class="fa-solid fa-inbox text-6xl text-gray-300 mb-4"></i>
                <p class="text-lg font-medium">Belum ada data riwayat input.</p>
            </div>
        @endforelse

        {{-- Pagination --}}
        @if ($batches->hasPages())
            <div class="flex flex-col items-center mt-10 space-y-3">
                <p class="text-gray-600 text-sm">
                    Menampilkan <span class="font-semibold text-blue-700">{{ $batches->firstItem() }}</span> 
                    hingga <span class="font-semibold text-blue-700">{{ $batches->lastItem() }}</span> 
                    dari <span class="font-semibold text-blue-700">{{ $batches->total() }}</span> total data
                </p>

                <div class="inline-flex items-center space-x-1">
                    @if ($batches->onFirstPage())
                        <span class="px-3 py-1 rounded-md bg-gray-200 text-gray-500 cursor-not-allowed">←</span>
                    @else
                        <a href="{{ $batches->previousPageUrl() }}" class="px-3 py-1 rounded-md bg-blue-600 text-white hover:bg-blue-700">←</a>
                    @endif

                    @foreach ($batches->getUrlRange(1, $batches->lastPage()) as $page => $url)
                        @if ($page == $batches->currentPage())
                            <span class="px-3 py-1 rounded-md bg-blue-700 text-white font-semibold">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="px-3 py-1 rounded-md bg-blue-100 text-blue-700 hover:bg-blue-200">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($batches->hasMorePages())
                        <a href="{{ $batches->nextPageUrl() }}" class="px-3 py-1 rounded-md bg-blue-600 text-white hover:bg-blue-700">→</a>
                    @else
                        <span class="px-3 py-1 rounded-md bg-gray-200 text-gray-500 cursor-not-allowed">→</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

<script>
// Toggle tabel batch
document.querySelectorAll('.toggleTable').forEach(btn => {
    btn.addEventListener('click', function() {
        const batch = this.dataset.batch;
        const table = document.getElementById('table-' + batch);
        table.classList.toggle('hidden');
        this.innerHTML = table.classList.contains('hidden')
            ? `<i class="fa-solid fa-table"></i> Lihat Data`
            : `<i class="fa-solid fa-eye-slash"></i> Sembunyikan`;
    });
});

// SweetAlert konfirmasi hapus
document.querySelectorAll('.deleteBatchBtn').forEach(btn => {
    btn.addEventListener('click', function() {
        const form = this.closest('form');
        Swal.fire({
            title: 'Yakin ingin menghapus batch ini?',
            text: "Semua data dalam batch ini akan dihapus permanen.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
    });
});

// Filter batch berdasarkan kode
document.getElementById('searchBatch').addEventListener('input', function() {
    const query = this.value.toLowerCase().trim();
    document.querySelectorAll('.batch-card').forEach(card => {
        const batchCode = card.dataset.batch;
        card.style.display = batchCode.includes(query) ? '' : 'none';
    });
});

// Format waktu lokal user
document.querySelectorAll('.local-time').forEach(el => {
    const time = new Date(el.dataset.time);
    el.textContent = time.toLocaleString(undefined, {
        weekday: 'short', year: 'numeric', month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
});
</script>
@endsection
