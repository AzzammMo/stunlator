@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-blue-100 p-8">
    <div class="max-w-7xl mx-auto bg-white rounded-3xl shadow-2xl p-8 border border-blue-100 relative overflow-hidden">

        {{-- Dekorasi background --}}
        <div class="absolute -top-10 -right-10 opacity-10">
            <i class="fa-solid fa-baby fa-10x text-blue-400"></i>
        </div>

         {{-- Header Section --}}
        <div class="flex flex-col items-center text-center mb-8">
            <div class="bg-blue-100 p-4 rounded-full mb-4 shadow-md">
                <i class="fa-solid fa-baby text-blue-600 text-5xl"></i>
            </div>
            <h1 class="text-3xl font-extrabold text-blue-700">STUNLATOR Web</h1>
            <h2 class="text-xl font-semibold text-blue-600 mt-1">Sistem Pendataan & Kalkulasi Stunting Provinsi Kalimantan Tengah</h2>
            <p class="text-gray-500 mt-3 max-w-2xl">
                Silakan masukkan data gizi anak per kabupaten/kota. Data yang dimasukkan akan otomatis tersimpan hingga direset.
                Gunakan form ini untuk memonitor target stunting, prelakteal, ASI eksklusif, MP-ASI, dan pemantauan gizi anak.
            </p>
        </div>

        <form method="POST" action="{{ route('input.store') }}" id="dataForm">
            @csrf
            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2 text-lg">
                    <i class="fa-solid fa-map-location-dot text-blue-500 mr-2"></i>
                    Pilih Provinsi
                </label>
                <select id="province" name="province_id"
                        class="border border-blue-300 rounded-lg w-full p-3 bg-blue-50 text-gray-700 focus:ring-2 focus:ring-blue-400 focus:outline-none">
                    <option value="">-- Pilih Provinsi --</option>
                    <option value="1">Kalimantan Tengah</option>
                </select>
            </div>

            <div id="regency-section" class="hidden transition-all duration-500">
                <div class="overflow-x-auto bg-white rounded-xl shadow-md border border-gray-200">
                    <table class="min-w-full text-sm text-gray-800 border-collapse">
                        <thead class="bg-blue-700 text-white">
                            <tr>
                                <th class="px-4 py-3 text-left">Kabupaten / Kota</th>
                                <th class="px-4 py-3 text-center">Target Stunting (&lt;20%)</th>
                                <th class="px-4 py-3 text-center">Stunting (%)</th>
                                <th class="px-4 py-3 text-center">Target Prelakteal (&lt;10%)</th>
                                <th class="px-4 py-3 text-center">Prelakteal (%)</th>
                                <th class="px-4 py-3 text-center">Target ASI Eksklusif (&ge;80%)</th>
                                <th class="px-4 py-3 text-center">ASI Eksklusif (%)</th>
                                <th class="px-4 py-3 text-center">Target MP-ASI (&ge;80%)</th>
                                <th class="px-4 py-3 text-center">MP-ASI (%)</th>
                                <th class="px-4 py-3 text-center">Target Pemantauan (&ge;80%)</th>
                                <th class="px-4 py-3 text-center">Pemantauan (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($regencies as $index => $regency)
                            <tr class="{{ $index % 2 === 0 ? 'bg-blue-50' : 'bg-gray-100' }} hover:bg-blue-100 transition duration-200">
                                <td class="px-4 py-3 font-semibold text-gray-800 border border-gray-200">{{ $regency->name }}</td>

                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="target_stunting[{{ $regency->id }}]" class="input-target" min="0" max="100">
                                </td>
                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="stunting[{{ $regency->id }}]" class="input-value" min="0" max="100">
                                </td>

                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="target_prelakteal[{{ $regency->id }}]" class="input-target" min="0" max="100">
                                </td>
                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="prelakteal[{{ $regency->id }}]" class="input-value" min="0" max="100">
                                </td>

                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="target_asi[{{ $regency->id }}]" class="input-target" min="0" max="100">
                                </td>
                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="asi_eksklusif[{{ $regency->id }}]" class="input-value" min="0" max="100">
                                </td>

                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="target_mp_asi[{{ $regency->id }}]" class="input-target" min="0" max="100">
                                </td>
                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="mp_asi[{{ $regency->id }}]" class="input-value" min="0" max="100">
                                </td>

                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="target_pemantauan[{{ $regency->id }}]" class="input-target" min="0" max="100">
                                </td>
                                <td class="px-4 py-3 text-center border border-gray-200">
                                    <input type="number" name="pemantauan[{{ $regency->id }}]" class="input-value" min="0" max="100">
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-center gap-4 mt-8">
                    <button type="submit" id="submitBtn"
                        class="bg-blue-600 text-white px-8 py-3 rounded-lg shadow-md hover:bg-blue-700 transition text-lg font-semibold flex items-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i> Simpan Data
                    </button>

                    <button type="button" id="resetBtn"
                        class="bg-red-500 text-white px-8 py-3 rounded-lg shadow-md hover:bg-red-600 transition text-lg font-semibold flex items-center gap-2">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.input-value, .input-target {
    width: 5rem;
    border: 1px solid #cbd5e1;
    border-radius: 0.375rem;
    padding: 0.375rem;
    text-align: center;
}
.input-value.correct { border-color: #16a34a; background-color: #dcfce7; }
.input-value.incorrect { border-color: #dc2626; background-color: #fee2e2; }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('dataForm');
    const provinceSelect = document.getElementById('province');
    const regencySection = document.getElementById('regency-section');
    const resetBtn = document.getElementById('resetBtn');

    provinceSelect.addEventListener('change', () => {
        regencySection.classList.toggle('hidden', !provinceSelect.value);
    });

    // Load data dari localStorage
    const savedData = JSON.parse(localStorage.getItem('inputData')) || {};
    for (const [name, value] of Object.entries(savedData)) {
        const input = document.querySelector(`[name="${name}"]`);
        if (input) input.value = value;
    }

    // Simpan otomatis
    document.querySelectorAll('input').forEach(input => {
        input.addEventListener('input', () => {
            const data = JSON.parse(localStorage.getItem('inputData')) || {};
            data[input.name] = input.value;
            localStorage.setItem('inputData', JSON.stringify(data));
        });
    });

    // Reset tombol
    resetBtn.addEventListener('click', () => {
        Swal.fire({
            title: 'Reset semua data?',
            text: 'Semua nilai akan dikosongkan dari tabel.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, reset!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                localStorage.removeItem('inputData');
                form.reset();
                Swal.fire('Berhasil', 'Semua nilai sudah direset.', 'success');
            }
        });
    });

    // Validasi submit
    form.addEventListener('submit', (e) => {
        const allFilled = Array.from(document.querySelectorAll('.input-value, .input-target')).every(i => i.value !== '');
        if (!allFilled) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'Form belum lengkap', text: 'Isi semua kolom sebelum menyimpan!' });
        } else {
            Swal.fire({
                icon: 'success',
                title: 'Data tersimpan!',
                text: 'Data berhasil disimpan.',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
});
</script>
@endsection
