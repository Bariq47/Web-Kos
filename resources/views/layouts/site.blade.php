<!DOCTYPE html>
<html lang="id" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Website Kos')</title>

    <script>
        (function () {
            try {
                var t = localStorage.getItem('theme');
                if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                document.documentElement.setAttribute('data-bs-theme', t);
            } catch (e) {
                document.documentElement.setAttribute('data-bs-theme', 'light');
            }
        })();
    </script>

    @vite('resources/sass/app.scss')
</head>

<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-md bg-body-tertiary border-bottom sticky-top">
        <div class="container" style="max-width: 1280px;">
            <a href="{{ url('/') }}" class="navbar-brand d-flex align-items-center gap-2">
                <span class="bg-primary text-white rounded d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-building"></i>
                </span>
                <span class="fw-semibold">Website Kos</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavbar"
                aria-controls="siteNavbar" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="siteNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-md-0">
                    <li class="nav-item"><a href="{{ url('/') }}#katalog" class="nav-link">Katalog Kost</a></li>
                    <li class="nav-item"><a href="{{ url('/') }}#cara-booking" class="nav-link">Cara Booking</a></li>
                </ul>

                <div class="d-flex align-items-center gap-2 py-2 py-md-0">
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-theme-toggle title="Ganti tema">
                        <i class="bi bi-moon-fill theme-icon-moon"></i>
                        <i class="bi bi-sun-fill theme-icon-sun d-none"></i>
                    </button>
                    <div id="navbar-auth" class="d-flex align-items-center gap-2"></div>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="py-3 bg-body-tertiary border-top mt-auto">
        <div class="container text-center text-body-secondary small" style="max-width: 1280px;">
            &copy; {{ date('Y') }} Website Kos. Temukan kos impianmu.
        </div>
    </footer>

    @vite('resources/js/app.js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        window.swalSuccess = (text, title = 'Berhasil') =>
            Swal.fire({ icon: 'success', title, text, confirmButtonText: 'OK', confirmButtonColor: '#0d6efd' });
        window.swalError = (text, title = 'Gagal') =>
            Swal.fire({ icon: 'error', title, text, confirmButtonText: 'OK', confirmButtonColor: '#0d6efd' });
        window.swalConfirm = (text, title = 'Konfirmasi', confirmButtonText = 'Ya') =>
            Swal.fire({
                icon: 'warning',
                title,
                text,
                showCancelButton: true,
                confirmButtonText,
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                reverseButtons: true,
            }).then((r) => r.isConfirmed);
    </script>
    @stack('scripts')
</body>

</html>
