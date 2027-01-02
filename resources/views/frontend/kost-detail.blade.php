@extends('layouts.site')

@section('page', 'kost-detail')
@section('title', 'Detail Kost — Website Kos')

@section('content')
    <div class="container py-4" style="max-width: 1280px;">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Detail Kost</li>
            </ol>
        </nav>
        <div id="kost-detail" data-kost-id="{{ $kostId }}"></div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var wrap = document.getElementById('kost-detail');
        var id = wrap ? wrap.dataset.kostId : null;
        if (!wrap || !id) return;

        var user = null;
        try { user = JSON.parse(localStorage.getItem('kos_user')); } catch (e) {}

        function money(v) { return 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID'); }
        function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

        wrap.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';

        fetch('/api/v1/kosts/' + id, { headers: { 'Accept': 'application/json' } })
            .then((r) => r.json())
            .then((res) => {
                var k = res.data;
                if (!k) { wrap.innerHTML = '<div class="alert alert-danger">Kost tidak ditemukan.</div>'; return; }
                var rooms = k.rooms || [];
                var avail = rooms.filter((r) => r.availability).length;
                var price = rooms.length ? Math.min(...rooms.map((r) => Number(r.price))) : 0;
                var dailyPrices = rooms.map((r) => Number(r.price_per_day || 0)).filter((v) => v > 0);
                var dailyPrice = dailyPrices.length ? Math.min(...dailyPrices) : 0;
                var photo = k.photo_url
                    ? '<img src="' + esc(k.photo_url) + '" class="img-fluid rounded shadow-sm w-100" alt="' + esc(k.name) + '" style="max-height: 360px; object-fit: cover;">'
                    : '<div class="d-flex align-items-center justify-content-center bg-body-secondary rounded" style="height: 240px;"><i class="bi bi-house fs-1 text-secondary"></i></div>';

                var roomsHtml = rooms.map((room) =>
                    '<div class="col-md-6 col-lg-4"><div class="card h-100 shadow-sm">' +
                    '<div class="card-body">' +
                    '<div class="d-flex justify-content-between align-items-start mb-2">' +
                    '<h6 class="mb-0">' + esc(room.room_name) + '</h6>' +
                    '<span class="badge ' + (room.availability ? 'text-bg-success' : 'text-bg-danger') + '">' + (room.availability ? 'Tersedia' : 'Tidak Tersedia') + '</span></div>' +
                    '<div class="text-primary fw-semibold">' + money(room.price) + '<span class="text-body-secondary small fw-normal">/bulan</span></div>' +
                    (room.price_per_day ? '<div class="small text-body-secondary">atau ' + money(room.price_per_day) + '/hari</div>' : '') +
                    (room.description ? '<div class="small text-body-secondary mt-1">' + esc(room.description) + '</div>' : '') +
                    '</div><div class="card-footer bg-transparent border-0">' +
                    '<button class="btn btn-sm ' + (room.availability ? 'btn-primary' : 'btn-secondary disabled') + '" ' +
                    (room.availability ? 'data-book="' + room.id + '"' : 'disabled') + '>' +
                    (room.availability ? 'Booking' : 'Tidak Tersedia') + '</button></div></div></div>'
                ).join('');

                wrap.innerHTML =
                    '<div class="row g-4">' +
                    '<div class="col-lg-5">' + photo + '</div>' +
                    '<div class="col-lg-7">' +
                    '<h1 class="h3 fw-bold">' + esc(k.name) + '</h1>' +
                    '<div class="text-body-secondary mb-2"><i class="bi bi-geo-alt me-1"></i>' + esc(k.address) + '</div>' +
                    '<p>' + esc(k.description) + '</p>' +
                    '<div class="mt-3"><span class="text-body-secondary small">Harga mulai dari</span><div class="h5 text-warning fw-bold">' + money(price) + ' <span class="text-body-secondary small fw-normal">/bulan</span></div>' +
                    (dailyPrice ? '<div class="small text-body-secondary">atau ' + money(dailyPrice) + '/hari</div>' : '') + '</div>' +
                    '</div></div>' +
                    '<hr class="my-4">' +
                    '<h2 class="h5 fw-bold mb-3">Daftar Kamar</h2>' +
                    '<div class="row g-4">' + (roomsHtml || '<div class="col-12"><p class="text-body-secondary">Belum ada kamar.</p></div>') + '</div>';

                wrap.querySelectorAll('[data-book]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        if (!user) {
                            await Swal.fire({ icon: 'info', title: 'Login diperlukan', text: 'Login dulu sebagai penyewa untuk booking.', confirmButtonText: 'Ke Halaman Login', confirmButtonColor: '#0d6efd' });
                            window.location.href = '/masuk';
                            return;
                        }
                        if (user.role !== 'penyewa') {
                            swalError('Hanya akun penyewa yang bisa melakukan booking.');
                            return;
                        }
                        window.location.href = '/penyewa?book=' + btn.dataset.book;
                    });
                });
            })
            .catch(() => {
                wrap.innerHTML = '<div class="alert alert-danger">Gagal memuat detail kost.</div>';
            });
    })();
</script>
@endpush