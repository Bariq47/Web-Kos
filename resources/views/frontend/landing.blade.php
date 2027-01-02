@extends('layouts.site')

@section('page', 'landing')
@section('title', 'Website Kos — Temukan Kos Impianmu')

@section('content')
    <section class="py-5 bg-body-secondary bg-opacity-50 border-bottom">
        <div class="container" style="max-width: 1280px;">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <h1 class="display-5 fw-bold lh-sm mb-3">Temukan kost nyaman, aman, dan siap huni di sekitar Anda.</h1>
                    <p class="lead text-body-secondary mb-4">Bandingkan fasilitas kamar, cek ketersediaan langsung, dan ajukan booking dalam hitungan menit.</p>
                    <div class="d-flex flex-column flex-sm-row gap-2" style="max-width: 540px;">
                        <div class="input-group flex-grow-1">
                            <span class="input-group-text bg-body"><i class="bi bi-search"></i></span>
                            <input type="search" id="kost-search" class="form-control" placeholder="Cari nama kost atau lokasi...">
                        </div>
                        <button class="btn btn-primary" id="search-btn" type="button"><i class="bi bi-search me-1"></i>Cari Kost</button>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block">
                    <div class="rounded border overflow-hidden">
                        <div class="d-flex align-items-center justify-content-center bg-body-secondary" style="height: 240px;">
                            <i class="bi bi-houses-fill text-primary" style="font-size: 6rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="katalog" class="py-5">
        <div class="container" style="max-width: 1280px;">
            <div class="mb-4">
                <h2 class="h4 fw-bold mb-1">Daftar Kost Tersedia</h2>
                <p class="text-body-secondary small mb-0" id="catalog-count"></p>
            </div>
            <div id="kost-list" class="row g-4"></div>
        </div>
    </section>

    <section id="cara-booking" class="py-5 bg-body-secondary bg-opacity-50 border-top">
        <div class="container" style="max-width: 1280px;">
            <h2 class="h4 fw-bold mb-4 text-center">Cara Booking</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 text-center">
                        <div class="card-body p-4">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;"><i class="bi bi-search fs-4"></i></div>
                            <h3 class="h6 fw-bold">1. Cari Kost</h3>
                            <p class="text-body-secondary small mb-0">Telusuri katalog dan pilih kost yang sesuai kebutuhanmu.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 text-center">
                        <div class="card-body p-4">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;"><i class="bi bi-calendar-plus fs-4"></i></div>
                            <h3 class="h6 fw-bold">2. Ajukan Booking</h3>
                            <p class="text-body-secondary small mb-0">Pilih kamar tersedia dan tentukan rentang tanggal hunian.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 text-center">
                        <div class="card-body p-4">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;"><i class="bi bi-check-circle fs-4"></i></div>
                            <h3 class="h6 fw-bold">3. Bayar &amp; Huni</h3>
                            <p class="text-body-secondary small mb-0">Booking dikonfirmasi admin, lalu kamu bisa membayar dan menghuni.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        var searchEl = document.getElementById('kost-search');
        var btn = document.getElementById('search-btn');
        var listEl = document.getElementById('kost-list');
        var countEl = document.getElementById('catalog-count');
        var timer = null;

        function money(v) {
            return 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID');
        }
        function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

        function load(search) {
            listEl.innerHTML = '<div class="col-12 text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="mt-2 text-body-secondary">Memuat data…</div></div>';
            fetch('/api/v1/kosts' + (search ? '?search=' + encodeURIComponent(search) : ''), { headers: { 'Accept': 'application/json' } })
                .then((r) => r.json())
                .then((res) => {
                    var items = res.data || [];
                    countEl.textContent = 'Menampilkan ' + items.length + ' kost';
                    if (!items.length) {
                        listEl.innerHTML = '<div class="col-12"><div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Belum ada kost.</div></div>';
                        return;
                    }
                    listEl.innerHTML = items.map((kost) => {
                        var rooms = kost.rooms || [];
                        var avail = rooms.filter((r) => r.availability).length;
                        var price = rooms.length ? Math.min(...rooms.map((r) => Number(r.price))) : 0;
                        var dailyPrices = rooms.map((r) => Number(r.price_per_day || 0)).filter((v) => v > 0);
                        var dailyPrice = dailyPrices.length ? Math.min(...dailyPrices) : 0;
                        var photo = kost.photo_url
                            ? '<img src="' + esc(kost.photo_url) + '" class="card-img-top" alt="' + esc(kost.name) + '" style="height: 180px; object-fit: cover;">'
                            : '<div class="d-flex align-items-center justify-content-center bg-body-secondary" style="height: 180px;"><i class="bi bi-house fs-1 text-secondary"></i></div>';
                        return '<div class="col-sm-6 col-lg-4"><div class="card h-100 shadow-sm">' + photo +
                            '<div class="card-body d-flex flex-column">' +
                            '<div class="d-flex justify-content-between align-items-start mb-1"><h5 class="card-title mb-0 fw-semibold">' + esc(kost.name) + '</h5>' +
                            '<span class="badge ' + (avail > 0 ? 'text-bg-success' : 'text-bg-danger') + '">' + (avail > 0 ? 'Tersedia' : 'Tidak Tersedia') + '</span></div>' +
                            '<div class="text-body-secondary small mb-2"><i class="bi bi-geo-alt me-1"></i>' + esc(kost.address) + '</div>' +
                            '<div class="mt-auto"><span class="text-warning fw-semibold">Mulai ' + money(price) + '</span> <span class="text-body-secondary small">/bulan</span>' +
                            (dailyPrice ? '<div class="small text-body-secondary">atau ' + money(dailyPrice) + '/hari</div>' : '') + '</div>' +
                            '</div><div class="card-footer bg-body-tertiary border-0 d-flex align-items-center justify-content-between">' +
                            '<span class="small text-body-secondary">' + avail + ' kamar tersedia</span>' +
                            '<a href="/kost/' + kost.id + '" class="btn btn-primary btn-sm">Lihat Detail</a></div></div></div>';
                    }).join('');
                })
                .catch(() => {
                    listEl.innerHTML = '<div class="col-12"><div class="alert alert-danger">Gagal memuat katalog.</div></div>';
                });
        }

        searchEl.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(searchEl.value.trim()), 300); });
        btn.addEventListener('click', () => load(searchEl.value.trim()));
        load();
    })();
</script>
@endpush