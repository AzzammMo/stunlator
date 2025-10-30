@extends('layouts.app')

@section('content')
{{-- Font Awesome --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

{{-- Leaflet --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

{{-- Leaflet Image (untuk menyimpan peta sebagai gambar) --}}
<script src="https://unpkg.com/leaflet-image/leaflet-image.js"></script>

<style>
    /* Styling tooltip label kecil di samping titik */
    .label-tooltip {
        background: rgba(255,255,255,0.95);
        color: #0f172a;           /* teks gelap */
        border-radius: 6px;
        padding: 2px 6px;
        font-size: 11px;
        font-weight: 600;
        box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        border: 1px solid rgba(15,23,42,0.06);
    }

    /* Hilangkan panah default tooltip */
    .label-tooltip .leaflet-tooltip-tip {
        display: none;
    }
</style>

<div class="min-h-screen bg-gradient-to-br from-blue-50 to-blue-100 p-8">
    <div class="max-w-6xl mx-auto bg-white rounded-2xl shadow-lg p-6 border border-blue-100">
        {{-- Header --}}
        <h1 class="text-3xl font-bold text-blue-700 mb-6 flex items-center justify-center gap-3">
            <i class="fa-solid fa-map-location-dot"></i>
            Heatmap Persebaran Stunting - Batch {{ $batch_code }}
        </h1>

        {{-- Tombol Aksi --}}
        <div class="flex flex-wrap justify-center gap-3 mb-5">
            <button id="downloadMap" 
                class="bg-green-600 text-white px-5 py-2 rounded-lg shadow hover:bg-green-700 transition flex items-center gap-2">
                <i class="fa-solid fa-download"></i> Simpan Gambar
            </button>

            <a href="{{ route('input.riwayat') }}" 
                class="bg-blue-600 text-white px-5 py-2 rounded-lg shadow hover:bg-blue-700 transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Riwayat
            </a>
        </div>

        {{-- Map Container --}}
        <div id="map" class="rounded-xl shadow-md border border-gray-300" style="height: 640px;"></div>

        {{-- Legend --}}
        <div class="flex justify-center mt-6 space-x-6 text-sm font-semibold">
            <span class="flex items-center gap-2">
                <span class="w-5 h-5 bg-red-500 rounded-full"></span> <span class="text-red-600">Prioritas Tinggi</span>
            </span>
            <span class="flex items-center gap-2">
                <span class="w-5 h-5 bg-yellow-400 rounded-full"></span> <span class="text-yellow-500">Prioritas Sedang</span>
            </span>
            <span class="flex items-center gap-2">
                <span class="w-5 h-5 bg-green-500 rounded-full"></span> <span class="text-green-600">Prioritas Rendah</span>
            </span>
        </div>
    </div>
</div>

<script>
    // Inisialisasi peta dengan gaya standar (warna terang seperti semula)
    const map = L.map('map', { preferCanvas: true }).setView([-2.2, 113.9], 7.5);

    // 🌍 Tile layer OpenStreetMap (default)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors',
        crossOrigin: true
    }).addTo(map);

    // Data dari backend
    const data = @json($heatmapData);

    // Warna kategori titik
    const warnaKategori = {
        'Prioritas Tinggi': '#dc2626', // merah
        'Prioritas Sedang': '#f59e0b', // kuning
        'Prioritas Rendah': '#16a34a'  // hijau
    };

    const markers = [];

    // Loop semua data titik
    data.forEach(item => {
        const lat = Number(item.lat);
        const lng = Number(item.lng);
        if (!isFinite(lat) || !isFinite(lng)) return;

        const color = warnaKategori[item.kategori] || '#3b82f6';
        const namaLengkap = item.kota_kabupaten
            ? `${item.name} - ${item.kota_kabupaten}`
            : item.name;

        // 🔵 Titik persebaran
        const circle = L.circleMarker([lat, lng], {
            color,
            fillColor: color,
            fillOpacity: 0.85,
            radius: 16,
            weight: 2
        }).addTo(map);

        // 🏷️ Tooltip (tampil di halaman web)
        circle.bindTooltip(namaLengkap, {
            permanent: true,
            direction: 'right',
            offset: [12, 0],
            className: 'label-tooltip'
        });

        // 💬 Popup detail (klik titik)
        const popupHTML = `
            <div style="font-size:14px; color:#111;">
                <strong>${item.name}</strong><br>
                ${item.kota_kabupaten ? `<small>${item.kota_kabupaten}</small><br>` : ''}
                Skor Total: <b>${item.skor_total}</b><br>
                Kategori: <span style="color:${color}; font-weight:700">${item.kategori}</span>
            </div>
        `;
        circle.bindPopup(popupHTML);

        markers.push(circle);
    });

    // 🔍 Auto zoom ke area titik
    if (markers.length > 0) {
        const group = new L.featureGroup(markers);
        map.fitBounds(group.getBounds(), { padding: [40, 40] });
    }

    // 💾 Tombol simpan peta jadi gambar
    document.getElementById('downloadMap').addEventListener('click', () => {
        leafletImage(map, function (err, canvas) {
            if (err || !canvas) {
                alert('❌ Gagal menyimpan gambar. Coba refresh halaman.');
                console.error(err);
                return;
            }

            const ctx = canvas.getContext('2d');
            ctx.font = 'bold 13px "Segoe UI", sans-serif';
            ctx.textAlign = 'left';

            // Tambahkan label lokasi ke gambar (supaya ikut tersimpan)
            data.forEach(item => {
                const lat = Number(item.lat);
                const lng = Number(item.lng);
                if (!isFinite(lat) || !isFinite(lng)) return;

                const point = map.latLngToContainerPoint([lat, lng]);
                const label = item.kota_kabupaten
                    ? `${item.name} - ${item.kota_kabupaten}`
                    : item.name;

                const textWidth = ctx.measureText(label).width;

                // 🩶 Background label semi transparan
                ctx.fillStyle = 'rgba(255,255,255,0.9)';
                ctx.fillRect(point.x + 20, point.y - 12, textWidth + 10, 18);

                // ⚫ Border tipis hitam biar label tidak tenggelam
                ctx.strokeStyle = 'rgba(0,0,0,0.5)';
                ctx.lineWidth = 0.7;
                ctx.strokeRect(point.x + 20, point.y - 12, textWidth + 10, 18);

                // 🖋️ Tulis teks label
                ctx.fillStyle = '#111';
                ctx.fillText(label, point.x + 25, point.y + 3);
            });

            // Simpan hasil ke file PNG
            const link = document.createElement('a');
            link.href = canvas.toDataURL('image/png');
            link.download = 'heatmap-batch-{{ $batch_code }}.png';
            link.click();
        });
    });
</script>
@endsection