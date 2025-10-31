@extends('layouts.app')

@section('content')
{{-- Font Awesome --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />

{{-- Leaflet --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

{{-- dom-to-image-more (HD screenshot) --}}
<script src="https://cdn.jsdelivr.net/npm/dom-to-image-more@3.3.0/dist/dom-to-image-more.min.js"></script>

<style>
/* Tooltip pada peta */
.label-tooltip {
  background: rgba(255,255,255,0.9);
  color: #0f172a;
  border-radius: 6px;
  padding: 2px 6px;
  font-size: 11px;
  font-weight: 600;
  box-shadow: 0 1px 4px rgba(0,0,0,0.08);
  border: 1px solid rgba(15,23,42,0.06);
}
.label-tooltip .leaflet-tooltip-tip { display: none; }

/* Map container */
#map {
  height: 640px;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 0 12px rgba(0,0,0,0.1);
  position: relative;
}

/* Skeleton shimmer */
#map.skeleton::before {
  content: '';
  display: block;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
  background-size: 400% 100%;
  animation: shimmer 1.6s linear infinite;
  position: absolute;
  top:0; left:0; z-index: 999;
  border-radius: 16px;
}

@keyframes shimmer {
  0% { background-position: 100% 0; }
  100% { background-position: -100% 0; }
}

/* Loader berputar */
#mapLoader {
  position: absolute;
  top:50%; left:50%;
  transform: translate(-50%, -50%);
  z-index: 1000;
  font-size: 32px;
  color: #3b82f6;
  display: none;
  pointer-events: none;
}

/* Legend */
.legend-item {
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
  font-size: 14px;
}
.legend-color {
  width: 20px;
  height: 20px;
  border-radius: 4px;
  border: 1px solid #ccc;
}
</style>

<div class="min-h-screen bg-gradient-to-br from-blue-50 to-blue-100 p-8">
  <div id="captureArea" class="max-w-6xl mx-auto bg-white rounded-2xl shadow-lg p-6 border border-blue-100">
    <h1 class="text-3xl font-bold text-blue-700 mb-6 text-center">
      <i class="fa-solid fa-map-location-dot"></i> Heatmap Persebaran Stunting - Batch {{ $batch_code }}
    </h1>

    <div class="flex justify-center gap-3 mb-5">
      <button id="saveScreenshot" 
        class="bg-green-600 text-white px-5 py-2 rounded-lg shadow hover:bg-green-700 transition flex items-center gap-2">
        <i class="fa-solid fa-camera"></i> Simpan Gambar
      </button>
      <a href="{{ route('input.riwayat') }}" 
        class="bg-blue-600 text-white px-5 py-2 rounded-lg shadow hover:bg-blue-700 transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Kembali
      </a>
    </div>

    <div id="map" class="skeleton border border-gray-300">
      <div id="mapLoader"><i class="fa-solid fa-spinner fa-spin"></i></div>
    </div>

    <!-- Legend kategori -->
    <div class="mt-6 flex justify-center gap-6">
      <div class="legend-item"><span class="legend-color" style="background:#dc2626"></span>Prioritas Tinggi</div>
      <div class="legend-item"><span class="legend-color" style="background:#f59e0b"></span>Prioritas Sedang</div>
      <div class="legend-item"><span class="legend-color" style="background:#16a34a"></span>Prioritas Rendah</div>
    </div>
  </div>
</div>

<script>
const map = L.map('map', { zoomSnap: 0.25, zoomDelta: 0.25 }).setView([-2.2, 113.9], 8.2);

// Tile OpenStreetMap normal
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 18,
  attribution: '&copy; OpenStreetMap contributors',
  crossOrigin: true
}).addTo(map);

const geojsonMapping = {
  'Kabupaten Barito Selatan': 'Barito-Selatan.geojson',
  'Kabupaten Barito Timur': 'Barito-Timur.geojson',
  'Kabupaten Barito Utara': 'Barito-Utara.geojson',
  'Kabupaten Gunung Mas': 'Gunung-Mas.geojson',
  'Kabupaten Kapuas': 'Kapuas.geojson',
  'Kabupaten Katingan': 'Katingan.geojson',
  'Kabupaten Kotawaringin Barat': 'Kotawaringin-Barat.geojson',
  'Kabupaten Kotawaringin Timur': 'Kotawaringin-Timur.geojson',
  'Kabupaten Lamandau': 'Lamandau.geojson',
  'Kabupaten Murung Raya': 'Murung-Raya.geojson',
  'Kota Palangka Raya': 'Palangka-Raya.geojson',
  'Kabupaten Pulang Pisau': 'Pulang-Pisau.geojson',
  'Kabupaten Seruyan': 'Seruyan.geojson',
  'Kabupaten Sukamara': 'Sukamara.geojson'
};

const data = @json($heatmapData);
const warnaKategori = {
  'Prioritas Tinggi': '#dc2626',
  'Prioritas Sedang': '#f59e0b',
  'Prioritas Rendah': '#16a34a'
};

const geoLayers = [];
let loadedCount = 0;

// Tampilkan loader
const loader = document.getElementById('mapLoader');
loader.style.display = 'block';

data.forEach(item => {
  const geoFile = geojsonMapping[item.name];
  if (!geoFile) return;

  fetch(`/geojson/${geoFile}`).then(res => res.json()).then(geojson => {
    const color = warnaKategori[item.kategori] || '#16a34a';
    const layer = L.geoJSON(geojson, {
      style: { color:'#333', weight:1, fillColor:color, fillOpacity:0.7 }
    }).addTo(map);

    layer.bindTooltip(item.name, { permanent:true, direction:'center', className:'label-tooltip' });
    geoLayers.push(layer);
    loadedCount++;

    // Hilangkan skeleton & loader saat semua GeoJSON selesai dimuat
    if(loadedCount === data.length){
      document.getElementById('map').classList.remove('skeleton');
      loader.style.display = 'none';
      const group = L.featureGroup(geoLayers);
      map.fitBounds(group.getBounds(), { padding:[30,30] });
    }
  });
});

// Screenshot HD bersih
document.getElementById('saveScreenshot').addEventListener('click', async () => {
  const btn = document.getElementById('saveScreenshot');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';

  map.invalidateSize();
  const mapEl = document.getElementById('map');
  const rect = mapEl.getBoundingClientRect();
  const scale = 3;

  domtoimage.toPng(mapEl, {
    quality:1,
    bgcolor:'#fff',
    useCORS:true,
    cacheBust:true,
    width: rect.width * scale,
    height: rect.height * scale,
    style: { transform:`scale(${scale})`, transformOrigin:'top left', backgroundColor:'#fff' }
  }).then(dataUrl => {
    const link = document.createElement('a');
    link.download = 'heatmap-batch-{{ $batch_code }}.png';
    link.href = dataUrl;
    link.click();
    btn.innerHTML = '<i class="fa-solid fa-camera"></i> Simpan Gambar (HD)';
    btn.disabled = false;
  }).catch(err => {
    console.error(err);
    alert('❌ Gagal menyimpan gambar. Pastikan peta sudah termuat.');
    btn.innerHTML = '<i class="fa-solid fa-camera"></i> Simpan Gambar (HD)';
    btn.disabled = false;
  });
});
</script>
@endsection
