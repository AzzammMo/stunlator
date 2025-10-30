<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STUNLATOR</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-800">

    <!-- Navbar -->
    <header class="bg-gradient-to-r from-blue-700 to-blue-800 text-white shadow-lg">
        <div class="max-w-7xl mx-auto flex justify-between items-center p-4">
            <h1 class="text-2xl font-extrabold flex items-center gap-2 tracking-wide select-none">
                <i class="fa-solid fa-child-reaching text-green-400"></i>
                <span class="font-extrabold">
                    <span class="text-green-400">STUN</span><span class="text-blue-300">LATOR</span>
                </span>
            </h1>

            <nav class="flex space-x-4 border-l border-white/30 pl-4">
                <a href="{{ route('input.index') }}" 
                   class="px-3 py-2 rounded-md font-medium hover:bg-blue-600 transition {{ request()->routeIs('input.index') ? 'bg-blue-900' : '' }}">
                   <i class="fa-solid fa-database mr-1"></i> Input Data
                </a>
                <a href="{{ route('input.riwayat') }}" 
                   class="px-3 py-2 rounded-md font-medium hover:bg-blue-600 transition {{ request()->routeIs('input.riwayat') ? 'bg-blue-900' : '' }}">
                   <i class="fa-solid fa-clock-rotate-left mr-1"></i> Riwayat
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl mx-auto w-full p-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-gradient-to-r from-blue-900 via-blue-800 to-green-800 text-slate-100 text-center py-4 mt-auto text-sm shadow-inner">
        <div class="flex flex-col items-center space-y-1">
            <div class="flex items-center gap-2 text-base font-semibold tracking-wide">
                <i class="fa-solid fa-child-reaching text-green-400"></i>
                <span class="font-bold">
                    <span class="text-green-400">STUN</span><span class="text-blue-300">LATOR</span>
                </span>
            </div>
            <p class="text-slate-300 text-xs">
                Sistem Pendataan & Kalkulasi Stunting Provinsi Kalimantan Tengah
            </p>
            <p class="text-slate-400 text-[11px] mt-1">
                © {{ date('Y') }} STUNLATOR
            </p>
        </div>
    </footer>

</body>
</html>
