<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">\
    <title>@yield('title', 'Monitoring Website Kota Metro')</title>
    <link rel="stylesheet" href="/css/dashboard/admin/index.css" data-turbo-track="reload">
    <link rel="stylesheet" href="/css/layouts/layouts.css" data-turbo-track="reload">
    <link rel="shortcut icon" href="/images/logokomet.png?v=2" type="image/x-icon" data-turbo-track="reload">
    @vite('resources/js/app.js')
    <script>
        window.pageTasks = (() => {
            let requestController = new AbortController();
            let suspended = false;
            const intervals = new Set();

            function startInterval(task) {
                task.id = window.setInterval(task.callback, task.delay);
            }

            function suspend() {
                if (suspended) return;

                suspended = true;
                requestController.abort();
                intervals.forEach((task) => {
                    window.clearInterval(task.id);
                    task.id = null;
                });
            }

            function resume() {
                if (!suspended) return;

                requestController = new AbortController();
                suspended = false;
                intervals.forEach(startInterval);
            }

            function resetForNavigation() {
                requestController.abort();
                intervals.forEach((task) => window.clearInterval(task.id));
                intervals.clear();
                requestController = new AbortController();
                suspended = false;
            }

            window.addEventListener('pagehide', suspend);
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) resume();
            });

            return {
                stop: suspend,
                resume,
                resetForNavigation,
                get signal() {
                    return requestController.signal;
                },
                setInterval(callback, delay) {
                    const task = {
                        callback,
                        delay,
                        id: null
                    };
                    intervals.add(task);
                    if (!suspended) startInterval(task);
                    return task;
                },
                clearInterval(task) {
                    if (!task) return;
                    if (task.id !== null) window.clearInterval(task.id);
                    intervals.delete(task);
                }
            };
        })();
    </script>
</head>

<body>

    <section id="checkAllProgress" class="check-all-progress" data-turbo-permanent hidden aria-live="polite">
        <div class="check-all-progress-heading">
            <strong>Pengecekan Website</strong>
            <span data-progress-percent>0%</span>
        </div>
        <progress id="checkAllProgressBar" max="100" value="0">0%</progress>
        <p id="checkAllProgressMessage">Menunggu pengecekan...</p>
        <p id="checkAllProgressDetail"></p>
        <button id="checkAllProgressClose" type="button" hidden>Tutup</button>
    </section>

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <button type="button" class="sidebar-toggle" onclick="toggleSidebar()">
            <svg id="sidebar_off" xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="white">
                <path d="M440-760v-80h80v80h-80Zm0 640v-80h80v80h-80ZM280-760v-80h80v80h-80Zm0 640v-80h80v80h-80ZM120-760v-80h80v80h-80Zm0 640v-80h80v80h-80Zm480 0v-80h80v-560h-80v-80h240v80h-80v560h80v80H600ZM280-320 120-480l160-160 56 56-63 64h287v80H273l63 64-56 56Z" />
            </svg>
            <svg id="sidebar_on" xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="white">
                <path d="m680-320-56-56 63-64H440v-80h247l-63-64 56-56 160 160-160 160ZM200-200h80v-560h-80v560Zm-80 80v-720h240v720H120Zm320 0v-80h80v80h-80Zm0-640v-80h80v80h-80Zm160 640v-80h80v80h-80Zm0-640v-80h80v80h-80Zm160 640v-80h80v80h-80Zm0-640v-80h80v80h-80ZM200-200h80-80Z" />
            </svg>
        </button>
        </button>

        <div class="logo">

            <img src="{{ asset('images/logokomet.png') }}"
                alt="Logo Kota Metro"
                class="logo-metro">

            <h2>PEMERINTAH KOTA<br>METRO</h2>
            <p>Monitoring Website Kota Metro</p>

        </div>

        <div class="menu-title">
            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e3e3e3">
                <path d="M240-200h120v-240h240v240h120v-360L480-740 240-560v360Zm-80 80v-480l320-240 320 240v480H520v-240h-80v240H160Zm320-350Z" />
            </svg>
            <span>
                Menu Utama
            </span>
        </div>

        <div class="menu">
            <a href="{{ route('dashboard') }}"
                class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" id="dashboard"
                @if (request()->routeIs('dashboard')) aria-current="page" aria-disabled="true" tabindex="-1" @endif>
                <div class="menu-icon">
                    Dashboard
                    <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e3e3e3">
                        <path d="M600-160v-280h280v280H600ZM440-520v-280h440v280H440ZM80-160v-280h440v280H80Zm0-360v-280h280v280H80Zm440-80h280v-120H520v120ZM160-240h280v-120H160v120Zm520 0h120v-120H680v120ZM160-600h120v-120H160v120Zm360 0Zm-80 240Zm240 0ZM280-600Z" />
                    </svg>
                </div>
            </a>

            <a href="{{ route('website.index') }}"
                class="{{ request()->routeIs('website.index') ? 'active' : '' }}" id="daftar"
                @if (request()->routeIs('website.index')) aria-current="page" aria-disabled="true" tabindex="-1" @endif>
                <div class="menu-icon">
                    Daftar Website
                    <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e3e3e3">
                        <path d="M320-320h480v-400H320v400Zm0 80q-33 0-56.5-23.5T240-320v-480q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v480q0 33-23.5 56.5T800-240H320ZM160-80q-33 0-56.5-23.5T80-160v-560h80v560h560v80H160Zm160-720v480-480Z" />
                    </svg>
                </div>
            </a>

            <a href="{{ route('monitoring.index') }}"
                class="{{ request()->routeIs('monitoring.index') ? 'active' : '' }}" id="monitoring"
                @if (request()->routeIs('monitoring.index')) aria-current="page" aria-disabled="true" tabindex="-1" @endif>
                <div class="menu-icon">
                    Monitoring
                    <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e3e3e3">
                        <path d="M200-280h560q33 0 56.5-23.5T840-360v-240q0-33-23.5-56.5T760-680H200q-33 0-56.5 23.5T120-600v240q0 33 23.5 56.5T200-280Zm80 120v-40h-80q-66 0-113-47T40-360v-240q0-66 47-113t113-47h560q66 0 113 47t47 113v240q0 66-47 113t-113 47h-80v40H280Zm200-320Z" />
                    </svg>
                </div>
            </a>

            <a href="{{ route('riwayat.index') }}"
                class=" {{ request()->routeIs('riwayat.index') ? 'active' : '' }}" id="riwayat"
                @if (request()->routeIs('riwayat.index')) aria-current="page" aria-disabled="true" tabindex="-1" @endif>
                <div class="menu-icon">
                    Riwayat Monitoring
                    <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e3e3e3">
                        <path d="M480-80q-155 0-269-103T82-440h81q15 121 105.5 200.5T480-160q134 0 227-93t93-227q0-134-93-227t-227-93q-86 0-159.5 42.5T204-640h116v80H88q29-140 139-230t253-90q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm112-232L440-464v-216h80v184l128 128-56 56Z" />
                    </svg>
                </div>
            </a>
        </div>

        @if (auth()->user()->canManageWebsites())
        <div class="menu-title">
            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e3e3e3">
                <path d="M80-680v-80q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v80h-80v-80H160v80H80Zm240 560v-80H160q-33 0-56.5-23.5T80-280v-80h80v80h640v-80h80v80q0 33-23.5 56.5T800-200H640v80H320Zm160-400Zm-288 0 104-104-56-56L80-520l160 160 56-56-104-104Zm576 0L664-416l56 56 160-160-160-160-56 56 104 104Z" />
            </svg>
            <span>
                Sistem
            </span>
        </div>

        <div class="menu">
            <a href="{{ route('pengaturan.index') }}"
                class="{{ request()->routeIs('pengaturan.index') ? 'active' : '' }}" id="pengaturan"
                @if (request()->routeIs('pengaturan.index')) aria-current="page" aria-disabled="true" tabindex="-1" @endif>
                <div class="menu-icon">
                    Pengaturan
                    <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e3e3e3">
                        <path d="m370-80-16-128q-13-5-24.5-12T307-235l-119 50L78-375l103-78q-1-7-1-13.5v-27q0-6.5 1-13.5L78-585l110-190 119 50q11-8 23-15t24-12l16-128h220l16 128q13 5 24.5 12t22.5 15l119-50 110 190-103 78q1 7 1 13.5v27q0 6.5-2 13.5l103 78-110 190-118-50q-11 8-23 15t-24 12L590-80H370Zm70-80h79l14-106q31-8 57.5-23.5T639-327l99 41 39-68-86-65q5-14 7-29.5t2-31.5q0-16-2-31.5t-7-29.5l86-65-39-68-99 42q-22-23-48.5-38.5T533-694l-13-106h-79l-14 106q-31 8-57.5 23.5T321-633l-99-41-39 68 86 64q-5 15-7 30t-2 32q0 16 2 31t7 30l-86 65 39 68 99-42q22 23 48.5 38.5T427-266l13 106Zm42-180q58 0 99-41t41-99q0-58-41-99t-99-41q-59 0-99.5 41T342-480q0 58 40.5 99t99.5 41Zm-2-140Z" />
                    </svg>
                </div>
            </a>
            @if (auth()->user()->hasRole('admin'))
            <a href="{{ route('akun.index')}}"
                class="{{ request()->routeIs('akun.index') ? 'active' : '' }}" id="akun"
                @if (request()->routeIs('akun.index')) aria-current="page" aria-disabled="true" tabindex="-1" @endif>
                <div class="menu-icon">
                    Akun
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24px" width="24px" fill="#e3e3e3">
                        <path d="M5.85,17.1q1.27-0.98 2.85-1.54T12,15t3.3,0.56t2.85,1.54q0.88-1.03 1.36-2.33T20,12q0-3.33-2.34-5.66T12,4Q8.68,4 6.34,6.34T4,12q0,1.47 0.49,2.78q0.49,1.3 1.36,2.33Zm3.66-5.11Q8.5,10.98 8.5,9.5q0-1.48 1.01-2.49T12,6t2.49,1.01T15.5,9.5t-1.01,2.49T12,13q-1.47,0-2.49-1.01ZM12,22q-2.07,0-3.9-0.79q-1.82-0.79-3.17-2.14Q3.58,17.73 2.79,15.9T2,12Q2,9.92 2.79,8.1Q3.58,6.27 4.93,4.93Q6.28,3.57 8.1,2.79Q9.93,2 12,2t3.9,0.79t3.17,2.14q1.35,1.35 2.14,3.17Q22,9.92 22,12t-0.79,3.9t-2.14,3.17q-1.35,1.35-3.17,2.14T12,22Zm2.5-2.39q1.18-0.39 2.15-1.11q-0.98-0.73-2.15-1.11T12,17T9.5,17.39Q8.33,17.77 7.35,18.5q0.98,0.73 2.15,1.11T12,20t2.5-0.39Zm-1.42-9.04Q13.5,10.15 13.5,9.5T13.08,8.42T12,8T10.93,8.42T10.5,9.5t0.43,1.07T12,11t1.08-0.43ZM12,9.5Zm0,9Z" />
                    </svg>
                </div>
            </a>
            @endif
        </div>
        @endif
        <div class="logout">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit">
                    <div class="menu-icon">
                        Logout
                        <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e3e3e3">
                            <path d="M200-120q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h280v80H200v560h280v80H200Zm440-160-55-58 102-102H360v-80h327L585-622l55-58 200 200-200 200Z" />
                        </svg>
                    </div>
                </button>
            </form>
        </div>
    </aside>

    <!-- ISI HALAMAN -->
    <main class="main">
        <div class="page-content is-loading" id="pageContent" aria-busy="true">
            @yield('content')
            <div class="page-loader" role="status" aria-live="polite">
                <span class="page-loader-spinner" aria-hidden="true"></span>
                <span>Memuat halaman...</span>
            </div>
        </div>

        <footer>
        © {{ date('Y') }} Pemerintah Kota Metro |
        Sistem Monitoring Website
    </footer>
    </main>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const sdbaroff = document.getElementById('sidebar_off');
            const sdbaron = document.getElementById('sidebar_on');
            const btndebar = document.querySelector('.sidebar-toggle');

            // 1. Ubah class sidebar & button terlebih dahulu
            sidebar.classList.toggle('collapsed');
            if (btndebar) {
                btndebar.classList.toggle('collapsed');
            }

            // 2. Ambil posisi tombol SETELAH class di-toggle
            // Catatan: Jika ada CSS transition (animasi), gunakan lebar sidebar / class status langsung
            const lihatjarak = btndebar ? btndebar.getBoundingClientRect().left : 0;

            // 3. Cek kondisi berdasarkan status collapsed atau jarak tombol
            const isCollapsed = sidebar.classList.contains('collapsed');

            if (isCollapsed) {
                if (sdbaroff) sdbaroff.style.display = 'none';
                if (sdbaron) sdbaron.style.display = 'flex';
                localStorage.setItem('tombolbar', 'collapsed');
                localStorage.setItem('sidebarStatus', 'collapsed');
            } else {
                if (sdbaroff) sdbaroff.style.display = 'flex';
                if (sdbaron) sdbaron.style.display = 'none';
                localStorage.setItem('tombolbar', 'expanded');
                localStorage.setItem('sidebarStatus', 'expanded');
            }
        }

        function restoreSidebar() {
            const sidebar = document.getElementById('sidebar');
            const sdbaroff = document.getElementById('sidebar_off');
            const sdbaron = document.getElementById('sidebar_on');
            const btndebar = document.querySelector('.sidebar-toggle');

            const sidebarStatus = localStorage.getItem('sidebarStatus');

            // Restore posisi awal saat halaman di-load
            if (sidebarStatus === 'collapsed') {
                if (sidebar) sidebar.classList.add('collapsed');
                if (btndebar) btndebar.classList.add('collapsed');
                if (sdbaroff) sdbaroff.style.display = 'none';
                if (sdbaron) sdbaron.style.display = 'flex';
            } else {
                if (sdbaroff) sdbaroff.style.display = 'flex';
                if (sdbaron) sdbaron.style.display = 'none';
            }
        }

        restoreSidebar();
    </script>

</body>

</html>