@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="min-h-screen via-white to-blue-100 p-8">
    <div class="max-w-6xl mx-auto bg-white rounded-3xl shadow-2xl p-8 border border-blue-200">

        {{-- Header --}}
        <div class="flex flex-col items-center text-center mb-8">
            <h1 class="text-3xl font-extrabold text-blue-700">Dashboard Prioritas Wilayah Penanganan Stunting</h1>
            <h2 class="text-lg font-semibold text-blue-500 mt-1">Berbasis Skor Kesenjangan Indikator Pascakelahiran</h2>
        </div>

        {{-- Filter: Tahun, Provinsi, Kabupaten/Kota --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <div>
                <label class="block text-gray-700 font-semibold mb-2">Tahun</label>
                <select id="tahun" class="border border-blue-300 rounded-lg w-full p-3 bg-blue-50 text-gray-700 focus:ring-2 focus:ring-blue-400 focus:outline-none">
                    <option value="">-- Pilih Tahun --</option>
                    @foreach($tahunList as $tahun)
                        <option value="{{ $tahun }}">{{ $tahun }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-2">Provinsi</label>
                <select id="province" class="border border-blue-300 rounded-lg w-full p-3 bg-blue-50 text-gray-700 focus:ring-2 focus:ring-blue-400 focus:outline-none">
                    <option value="">-- Pilih Provinsi --</option>
                    @foreach($provinces as $province)
                        <option value="{{ $province->id }}">{{ $province->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-2">Kabupaten/Kota</label>
                <select id="regency" class="border border-blue-300 rounded-lg w-full p-3 bg-blue-50 text-gray-700 focus:ring-2 focus:ring-blue-400 focus:outline-none" disabled>
                    <option value="">-- Pilih Provinsi Dahulu --</option>
                </select>
            </div>
        </div>

        {{-- Tabel Hasil Perhitungan --}}
        <div id="hasilWrapper" class="overflow-x-auto bg-white rounded-xl shadow-md border border-gray-200 mb-8">
            <style>
                .badge {
                    display: inline-block;
                    padding: 0.25rem 0.75rem;
                    border-radius: 9999px;
                    font-size: 0.75rem;
                    font-weight: 700;
                    letter-spacing: 0.01em;
                }
                .badge-hijau { background-color: #dcfce7; color: #15803d; }
                .badge-merah { background-color: #fee2e2; color: #b91c1c; }
                .badge-oranye { background-color: #ffedd5; color: #c2410c; }
                .badge-netral { background-color: #f1f5f9; color: #64748b; }
                .skor-angka {
                    font-weight: 800;
                    font-size: 0.95rem;
                }
                .skor-hijau { color: #15803d; }
                .skor-merah { color: #b91c1c; }
                .skor-netral { color: #64748b; }
            </style>
            <h3 class="text-lg font-bold text-blue-700 px-4 pt-4">
                Hasil Perhitungan <span id="namaWilayah">– Pilih kabupaten/kota</span>
            </h3>
            <table class="min-w-full text-sm text-gray-800 border-collapse mt-3">
                <thead class="bg-blue-700 text-white">
                    <tr>
                        <th class="px-4 py-3 text-left w-12">No</th>
                        <th class="px-4 py-3 text-left">Indikator</th>
                        <th class="px-4 py-3 text-center">Target Program</th>
                        <th class="px-4 py-3 text-center w-32">Capaian (%)</th>
                        <th class="px-4 py-3 text-center w-20">Skor</th>
                        <th class="px-4 py-3 text-center w-40">Status</th>
                    </tr>
                </thead>
                <tbody id="indikatorTableBody">
                    @foreach($indikatorConfig as $key => $cfg)
                    <tr data-key="{{ $key }}">
                        <td class="px-4 py-2">{{ $loop->iteration }}</td>
                        <td class="px-4 py-2">{{ $cfg['label'] }}</td>
                        <td class="px-4 py-2 text-center">{{ $cfg['target'] }}</td>
                        <td class="px-4 py-2 text-center">
                            <input type="number" step="0.01" min="0" max="100"
                                   class="input-capaian" data-key="{{ $key }}"
                                   style="width:6rem;border:1px solid #cbd5e1;border-radius:0.375rem;padding:0.375rem;text-align:center;">
                        </td>
                        <td class="px-4 py-2 text-center skor-cell"><span class="skor-angka skor-netral">-</span></td>
                        <td class="px-4 py-2 text-center status-cell"><span class="badge badge-netral">-</span></td>
                    </tr>
                    @endforeach
                    <tr class="bg-gray-50 font-bold">
                        <td class="px-4 py-2" colspan="4">Total Skor</td>
                        <td class="px-4 py-2 text-center"><span id="totalSkor" class="skor-angka skor-netral">0</span></td>
                        <td class="px-4 py-2"></td>
                    </tr>
                    <tr class="bg-gray-50 font-bold">
                        <td class="px-4 py-2" colspan="4">Kategori Prioritas</td>
                        <td class="px-4 py-2"></td>
                        <td class="px-4 py-2 text-center"><span id="kategoriPrioritas" class="badge badge-netral">-</span></td>
                    </tr>
                </tbody>
            </table>

            {{-- Tombol aksi --}}
            <div class="flex justify-center gap-4 my-6">
                <button type="button" id="btnSimpan"
                        class="bg-blue-600 text-white px-6 py-3 rounded-lg shadow hover:bg-blue-700 transition font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Kabupaten/Kota
                </button>
                <button type="button" id="btnBerikutnya"
                        class="bg-gray-500 text-white px-6 py-3 rounded-lg shadow hover:bg-gray-600 transition font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-rotate-left"></i> Input Kabupaten/Kota Berikutnya
                </button>
                <button type="button" id="btnEksporExcel"
                        class="bg-green-600 text-white px-6 py-3 rounded-lg shadow hover:bg-green-700 transition font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-file-excel"></i> Ekspor Excel
                </button>
            </div>
        </div>

        {{-- Tabel Rekapitulasi --}}
        <div class="overflow-x-auto bg-white rounded-xl shadow-md border border-gray-200">
            <h3 class="text-lg font-bold text-blue-700 px-4 pt-4">Rekapitulasi per Kabupaten/Kota</h3>
            <table class="min-w-full text-sm text-gray-800 border-collapse mt-3">
                <thead class="bg-blue-700 text-white">
                    <tr>
                        <th class="px-4 py-3 text-left w-12">No</th>
                        <th class="px-4 py-3 text-left">Kabupaten/Kota</th>
                        <th class="px-4 py-3 text-center w-24">Skor</th>
                        <th class="px-4 py-3 text-center w-32">Kategori</th>
                    </tr>
                </thead>
                <tbody id="rekapTableBody">
                    <tr><td colspan="4" class="px-4 py-4 text-center text-gray-400">Belum ada data tersimpan.</td></tr>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Konfigurasi indikator dari server (target/ambang) dipakai untuk pratinjau skor di sisi klien.
    // Perhitungan resmi tetap dilakukan di server saat "Simpan Kabupaten/Kota" ditekan.
    const indikatorConfig = @json($indikatorConfig);

    const tahunSelect    = document.getElementById('tahun');
    const provinceSelect = document.getElementById('province');
    const regencySelect  = document.getElementById('regency');
    const namaWilayah    = document.getElementById('namaWilayah');
    const totalSkorEl    = document.getElementById('totalSkor');
    const kategoriEl     = document.getElementById('kategoriPrioritas');
    const btnSimpan      = document.getElementById('btnSimpan');
    const btnBerikutnya  = document.getElementById('btnBerikutnya');
    const btnEksporExcel = document.getElementById('btnEksporExcel');
    const rekapTableBody = document.getElementById('rekapTableBody');
    let currentInputId = null; // ID kabupaten/kota yang terakhir berhasil disimpan (dipakai untuk sheet "Hasil Perhitungan" saat ekspor)

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        ?? '{{ csrf_token() }}';

    // ---------- Provinsi -> Kabupaten/Kota (cascading dropdown) ----------
    provinceSelect.addEventListener('change', () => {
        regencySelect.innerHTML = '<option value="">-- Memuat... --</option>';
        regencySelect.disabled = true;
        resetForm(false);

        if (!provinceSelect.value) {
            regencySelect.innerHTML = '<option value="">-- Pilih Provinsi Dahulu --</option>';
            return;
        }

        fetch(`/input/regencies/${provinceSelect.value}`)
            .then(res => res.json())
            .then(data => {
                regencySelect.innerHTML = '<option value="">-- Pilih Kabupaten/Kota --</option>';
                data.forEach(r => {
                    const opt = document.createElement('option');
                    opt.value = r.id;
                    opt.textContent = r.name;
                    regencySelect.appendChild(opt);
                });
                regencySelect.disabled = false;
            });
    });

    regencySelect.addEventListener('change', () => {
        const label = regencySelect.selectedOptions[0]?.textContent;
        namaWilayah.textContent = regencySelect.value ? `– ${label}` : '– Pilih kabupaten/kota';
    });

    // ---------- Perhitungan skor otomatis (pratinjau real-time) ----------
    function hitungSkorStunting(capaian) {
        if (capaian < 2.5) return 0;
        if (capaian < 10) return 1;
        if (capaian < 20) return 2;
        if (capaian < 30) return 3;
        return 4;
    }
    function hitungSkorProtektif(capaian, ambang) {
        return capaian >= ambang ? 0 : 1;
    }
    function hitungSkorRisiko(capaian, ambang) {
        return capaian < ambang ? 0 : 1;
    }
    function statusProtektif(capaian, ambang) {
        return capaian >= ambang ? 'Tercapai' : 'Belum Tercapai';
    }
    function statusRisiko(capaian, ambang) {
        return capaian < ambang ? 'Tercapai' : 'Belum Tercapai';
    }

    function hitungBaris(key, capaian) {
        if (key === 'stunting') {
            return { skor: hitungSkorStunting(capaian), status: statusRisiko(capaian, 20) };
        }
        if (key === 'prelakteal') {
            return { skor: hitungSkorRisiko(capaian, 10), status: statusRisiko(capaian, 10) };
        }
        const ambang = indikatorConfig[key].ambang;
        return { skor: hitungSkorProtektif(capaian, ambang), status: statusProtektif(capaian, ambang) };
    }

    function hitungUlang() {
        let totalSkor = 0;
        let semuaTerisi = true;

        document.querySelectorAll('#indikatorTableBody tr[data-key]').forEach(row => {
            const key = row.dataset.key;
            const input = row.querySelector('.input-capaian');
            const skorCell = row.querySelector('.skor-cell');
            const statusCell = row.querySelector('.status-cell');
            const val = input.value;

            if (val === '') {
                semuaTerisi = false;
                skorCell.innerHTML = '<span class="skor-angka skor-netral">-</span>';
                statusCell.innerHTML = '<span class="badge badge-netral">-</span>';
                return;
            }

            const capaian = parseFloat(val);
            const { skor, status } = hitungBaris(key, capaian);
            const tercapai = status === 'Tercapai';

            skorCell.innerHTML = `<span class="skor-angka ${tercapai ? 'skor-hijau' : 'skor-merah'}">${skor}</span>`;
            statusCell.innerHTML = `<span class="badge ${tercapai ? 'badge-hijau' : 'badge-merah'}">${status}</span>`;
            totalSkor += skor;
        });

        if (semuaTerisi) {
            let kategori, kelasBadge, kelasSkor;
            if (totalSkor >= 7) {
                kategori = 'Tinggi'; kelasBadge = 'badge-merah'; kelasSkor = 'skor-merah';
            } else if (totalSkor >= 4) {
                kategori = 'Sedang'; kelasBadge = 'badge-oranye'; kelasSkor = 'skor-netral';
            } else {
                kategori = 'Rendah'; kelasBadge = 'badge-hijau'; kelasSkor = 'skor-hijau';
            }
            totalSkorEl.innerHTML = totalSkor;
            totalSkorEl.className = `skor-angka ${kelasSkor}`;
            kategoriEl.textContent = kategori;
            kategoriEl.className = `badge ${kelasBadge}`;
        } else {
            totalSkorEl.textContent = '0';
            totalSkorEl.className = 'skor-angka skor-netral';
            kategoriEl.textContent = '-';
            kategoriEl.className = 'badge badge-netral';
        }
    }

    document.getElementById('indikatorTableBody').addEventListener('input', e => {
        if (e.target.matches('.input-capaian')) hitungUlang();
    });

    // ---------- Reset form ----------
    function resetForm(keepRegencySelection = false) {
        document.querySelectorAll('.input-capaian').forEach(i => i.value = '');
        document.querySelectorAll('.skor-cell').forEach(c => c.innerHTML = '<span class="skor-angka skor-netral">-</span>');
        document.querySelectorAll('.status-cell').forEach(c => c.innerHTML = '<span class="badge badge-netral">-</span>');
        totalSkorEl.textContent = '0';
        totalSkorEl.className = 'skor-angka skor-netral';
        kategoriEl.textContent = '-';
        kategoriEl.className = 'badge badge-netral';
        if (!keepRegencySelection) {
            regencySelect.value = '';
            namaWilayah.textContent = '– Pilih kabupaten/kota';
        }
    }

    btnBerikutnya.addEventListener('click', () => {
        resetForm(false);
        currentInputId = null;
    });

    // ---------- Validasi sebelum simpan ----------
    function validasiForm() {
        if (!tahunSelect.value) {
            Swal.fire('Data Belum Lengkap', 'Silakan pilih tahun terlebih dahulu.', 'warning');
            return false;
        }
        if (!provinceSelect.value) {
            Swal.fire('Data Belum Lengkap', 'Silakan pilih provinsi terlebih dahulu.', 'warning');
            return false;
        }
        if (!regencySelect.value) {
            Swal.fire('Data Belum Lengkap', 'Silakan pilih kabupaten/kota terlebih dahulu.', 'warning');
            return false;
        }

        let pesan = null;
        document.querySelectorAll('.input-capaian').forEach(input => {
            if (pesan) return;
            if (input.value === '') {
                pesan = 'Lengkapi seluruh capaian indikator.';
            } else if (isNaN(parseFloat(input.value))) {
                pesan = 'Nilai capaian harus berupa angka.';
            } else {
                const v = parseFloat(input.value);
                if (v < 0 || v > 100) pesan = 'Nilai capaian harus berada pada rentang 0 sampai 100.';
            }
        });

        if (pesan) {
            Swal.fire('Data Belum Valid', pesan, 'warning');
            return false;
        }
        return true;
    }

    // ---------- Kumpulkan payload ----------
    function kumpulkanPayload(konfirmasiPerbarui = false) {
        const payload = {
            tahun: tahunSelect.value,
            province_id: provinceSelect.value,
            regency_id: regencySelect.value,
            konfirmasi_perbarui: konfirmasiPerbarui,
        };
        document.querySelectorAll('.input-capaian').forEach(input => {
            payload[input.dataset.key] = input.value;
        });
        return payload;
    }

    // ---------- Simpan Kabupaten/Kota ----------
    function simpanData(konfirmasiPerbarui = false) {
        fetch(`{{ route('input.store') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(kumpulkanPayload(konfirmasiPerbarui)),
        })
        .then(async res => {
            const data = await res.json();

            if (res.status === 409 && data.status === 'duplikat') {
                Swal.fire({
                    title: 'Data Sudah Ada',
                    text: data.message,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Perbarui Data',
                    cancelButtonText: 'Batalkan',
                    confirmButtonColor: '#2563eb',
                }).then(result => {
                    if (result.isConfirmed) simpanData(true);
                });
                return;
            }

            if (!res.ok) {
                Swal.fire('Gagal', data.message || 'Terjadi kesalahan saat menyimpan data.', 'error');
                return;
            }

            Swal.fire('Berhasil', data.message, 'success');
            currentInputId = data.data?.id ?? currentInputId;
            muatRekapitulasi();
        })
        .catch(() => {
            Swal.fire('Gagal', 'Tidak dapat terhubung ke server.', 'error');
        });
    }

    btnSimpan.addEventListener('click', () => {
        if (!validasiForm()) return;
        simpanData(false);
    });

    // ---------- Muat tabel rekapitulasi ----------
    function muatRekapitulasi() {
        const params = new URLSearchParams();
        if (tahunSelect.value) params.set('tahun', tahunSelect.value);
        if (provinceSelect.value) params.set('province_id', provinceSelect.value);

        fetch(`{{ route('input.rekapitulasi') }}?${params.toString()}`, {
            headers: { 'Accept': 'application/json' },
        })
            .then(res => {
                if (!res.ok) {
                    throw new Error(`Gagal memuat rekapitulasi (status ${res.status})`);
                }
                return res.json();
            })
            .then(data => {
                if (!data.length) {
                    rekapTableBody.innerHTML = '<tr><td colspan="4" class="px-4 py-4 text-center text-gray-400">Belum ada data tersimpan.</td></tr>';
                    return;
                }
                rekapTableBody.innerHTML = data.map((row, i) => {
                    const kelasBadge = row.kategori === 'Tinggi' ? 'badge-merah'
                        : row.kategori === 'Sedang' ? 'badge-oranye'
                        : 'badge-hijau';
                    return `
                    <tr>
                        <td class="px-4 py-2">${i + 1}</td>
                        <td class="px-4 py-2">${row.kabupaten ?? '-'}</td>
                        <td class="px-4 py-2 text-center font-semibold">${row.skor}</td>
                        <td class="px-4 py-2 text-center"><span class="badge ${kelasBadge}">${row.kategori}</span></td>
                    </tr>
                `;
                }).join('');
            })
            .catch(err => {
                console.error('muatRekapitulasi gagal:', err);
                rekapTableBody.innerHTML = '<tr><td colspan="4" class="px-4 py-4 text-center text-red-500">Gagal memuat data rekapitulasi. Cek console browser (F12) untuk detail.</td></tr>';
            });
    }

    tahunSelect.addEventListener('change', muatRekapitulasi);
    provinceSelect.addEventListener('change', muatRekapitulasi);

    // ---------- Ekspor Excel ----------
    btnEksporExcel.addEventListener('click', () => {
        const params = new URLSearchParams();
        if (tahunSelect.value) params.set('tahun', tahunSelect.value);
        if (provinceSelect.value) params.set('province_id', provinceSelect.value);
        if (currentInputId) params.set('input_id', currentInputId);
        window.location.href = `{{ route('input.export') }}?${params.toString()}`;
    });

    // Muat rekapitulasi awal saat halaman dibuka
    muatRekapitulasi();
});
</script>
@endsection