@extends('layouts.site')

@section('page', 'penyewa')
@section('title', 'Dashboard Penyewa — Website Kos')

@section('content')
    <div class="bg-body-tertiary border-bottom">
        <div class="container py-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="max-width: 1280px;">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-person-check fs-4"></i>
                </div>
                <div>
                    <h1 class="h4 fw-bold mb-0">Dashboard Penyewa</h1>
                    <p class="text-body-secondary small mb-0">Cari kost, buat booking, dan pantau statusnya.</p>
                </div>
            </div>
            <a href="/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house me-1"></i>Beranda</a>
        </div>
    </div>

    <div class="container py-4" style="max-width: 1280px;">
        <section class="mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-house-check text-primary"></i> Kamar Tersedia
                </h2>
                <span class="small text-body-secondary" id="rooms-count"></span>
            </div>
            <div id="rooms-list"></div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-calendar-plus text-primary"></i> Buat Booking
            </div>
            <div class="card-body">
                <form id="book-form" class="row g-3" novalidate>
                    <div class="col-12 col-md-3">
                        <label class="form-label">Kamar</label>
                        <select class="form-select" id="room-select" name="room_id" required></select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-2">
                        <label class="form-label">Jenis Sewa</label>
                        <select class="form-select" id="rental-type" name="rental_type" required>
                            <option value="monthly" selected>Bulanan</option>
                            <option value="daily">Harian</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" name="start_date" id="start_date" required>
                    </div>
                    <div class="col-12 col-sm-6 col-md-2" id="end-date-wrap" style="display: none;">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" class="form-control" name="end_date" id="end_date">
                    </div>
                    <div class="col-12 col-sm-6 col-md-2" id="duration-wrap">
                        <label class="form-label">Durasi</label>
                        <select class="form-select" id="duration-months" name="duration_months" required>
                            @for($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ $i === 1 ? 'selected' : '' }}>{{ $i }} bulan</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-circle me-1"></i>Booking</button>
                    </div>
                    <div class="col-12"><div id="booking-estimate" class="small text-body-secondary">Pilih kamar dan tanggal untuk melihat perkiraan total.</div></div>
                </form>
            </div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center justify-content-between gap-2">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-journal-check text-primary"></i> Booking Saya</span>
                <span class="small text-body-secondary" id="bookings-count"></span>
            </div>
            <div class="card-body">
                <div id="bookings-list"></div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var user = null;
        try { user = JSON.parse(localStorage.getItem('kos_user')); } catch (e) {}
        if (!user || user.role !== 'penyewa') { window.location.href = '/masuk'; return; }

        var roomsEl = document.getElementById('rooms-list');
        var bookingsEl = document.getElementById('bookings-list');
        var bookForm = document.getElementById('book-form');
        var roomSelect = document.getElementById('room-select');
        var rentalTypeEl = document.getElementById('rental-type');
        var durationEl = document.getElementById('duration-months');
        var endDateWrap = document.getElementById('end-date-wrap');
        var durationWrap = document.getElementById('duration-wrap');
        var estimateEl = document.getElementById('booking-estimate');
        var roomsCountEl = document.getElementById('rooms-count');
        var bookingsCountEl = document.getElementById('bookings-count');
        var presetRoom = new URLSearchParams(window.location.search).get('book');
        var token = localStorage.getItem('kos_token');

        function money(v) { return 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID'); }
        function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
        function badge(status) {
            var map = { pending: 'text-bg-warning', confirmed: 'text-bg-success', cancelled: 'text-bg-secondary', completed: 'text-bg-success', paid: 'text-bg-success' };
            var label = { pending: 'Menunggu Konfirmasi', confirmed: 'Dikonfirmasi', cancelled: 'Dibatalkan', completed: 'Selesai', paid: 'Lunas' };
            return '<span class="badge rounded-pill ' + (map[status] || 'text-bg-light') + '">' + (label[status] || status) + '</span>';
        }
        function errMsg(res) { return res.errors ? Object.values(res.errors).flat().join(' ') : (res.message || 'Terjadi kesalahan.'); }
        function api(url, opts) {
            opts = opts || {};
            opts.headers = Object.assign({ 'Accept': 'application/json', 'Authorization': 'Bearer ' + token }, opts.headers || {});
            return fetch(url, opts).then((r) => r.json());
        }
        function parseDateOnly(v) {
            if (!v) return null;
            const d = new Date(v + 'T00:00:00');
            return isNaN(d) ? null : d;
        }
        function addMonthsNoOverflow(date, months) {
            const d = new Date(date);
            const day = d.getDate();
            d.setDate(1);
            d.setMonth(d.getMonth() + months);
            const lastDay = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
            d.setDate(Math.min(day, lastDay));
            return d;
        }
        function formatDateOnly(d) {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + day;
        }
        function monthlyEndDate(start, months) {
            const end = addMonthsNoOverflow(start, months);
            end.setDate(end.getDate() - 1);
            return end;
        }
        function syncRentalTypeFields() {
            const daily = rentalTypeEl.value === 'daily';
            endDateWrap.style.display = daily ? '' : 'none';
            durationWrap.style.display = daily ? 'none' : '';
            bookForm.end_date.required = daily;
            durationEl.required = !daily;
            updateBookingEstimate();
        }
        function updateBookingEstimate() {
            if (!estimateEl) return;
            const room = availableRooms.find((r) => String(r.id) === String(roomSelect.value));
            if (!room) { estimateEl.textContent = 'Pilih kamar untuk melihat perkiraan total.'; return; }
            const start = parseDateOnly(bookForm.start_date.value);
            if (!start) { estimateEl.textContent = 'Pilih tanggal mulai dulu.'; return; }
            if (rentalTypeEl.value === 'daily') {
                const end = parseDateOnly(bookForm.end_date.value);
                if (!end || end <= start) { estimateEl.textContent = 'Lengkapi tanggal selesai yang setelah tanggal mulai.'; return; }
                if (!room.price_per_day || Number(room.price_per_day) <= 0) {
                    estimateEl.textContent = 'Harga harian kamar ini belum diatur pemilik.';
                    return;
                }
                const days = Math.round((end - start) / 86400000);
                estimateEl.textContent = 'Perkiraan total (' + days + ' hari): ' + money(days * Number(room.price_per_day)) + '. Total final dihitung server saat booking dibuat.';
                return;
            }
            const months = Number(durationEl.value || 1);
            const end = monthlyEndDate(start, months);
            estimateEl.textContent = 'Perkiraan total (' + months + ' bulan, ' + formatDateOnly(start) + ' s/d ' + formatDateOnly(end) + '): ' + money(months * Number(room.price)) + '. Total final dihitung server saat booking dibuat.';
        }

        var availableRooms = [];
        async function loadRooms() {
            roomsEl.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            try {
                const res = await fetch('/api/v1/kosts', { headers: { 'Accept': 'application/json' } }).then((r) => r.json());
                availableRooms = [];
                (res.data || []).forEach((k) => {
                    (k.rooms || []).forEach((r) => { if (r.availability) availableRooms.push({ ...r, kost_name: k.name, photo_url: k.photo_url }); });
                });
                renderRooms();
                fillRoomSelect();
            } catch (e) {
                roomsEl.innerHTML = '<div class="alert alert-danger">' + esc(e.message) + '</div>';
            }
        }
        function renderRooms() {
            if (roomsCountEl) roomsCountEl.textContent = availableRooms.length ? availableRooms.length + ' kamar tersedia' : '';
            if (!availableRooms.length) { roomsEl.innerHTML = '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Tidak ada kamar tersedia.</div>'; return; }
            roomsEl.innerHTML = '<div class="row g-4">' + availableRooms.map((r) => {
                var photo = r.photo_url
                    ? '<img src="' + esc(r.photo_url) + '" class="card-img-top" alt="' + esc(r.kost_name) + '" style="height: 170px; object-fit: cover;">'
                    : '<div class="d-flex align-items-center justify-content-center bg-body-secondary" style="height: 170px;"><i class="bi bi-house fs-1 text-secondary"></i></div>';
                return '<div class="col-md-6 col-lg-4"><div class="card h-100 shadow-sm room-card">' + photo + '<div class="card-body d-flex flex-column">' +
                '<div class="text-body-secondary small mb-1"><i class="bi bi-building me-1"></i>' + esc(r.kost_name) + '</div>' +
                '<h6 class="fw-bold mb-1">' + esc(r.room_name) + '</h6>' +
                '<div class="d-flex align-items-center justify-content-between mb-3">' +
                '<div><span class="text-warning fw-bold fs-5">' + money(r.price) + '</span><span class="text-body-secondary small">/bulan</span>' +
                (r.price_per_day ? '<div class="small text-body-secondary">atau ' + money(r.price_per_day) + '/hari</div>' : '') + '</div>' +
                '<span class="badge rounded-pill text-bg-success">Tersedia</span></div>' +
                '<div class="d-flex gap-2 mt-auto">' +
                '<button class="btn btn-primary btn-sm flex-grow-1" data-book-room="' + r.id + '"><i class="bi bi-calendar-plus me-1"></i>Booking</button> ' +
                '<button class="btn btn-outline-secondary btn-sm" data-wish="' + r.id + '" title="Wishlist"><i class="bi bi-heart"></i></button>' +
                '</div></div></div></div>';
            }).join('') + '</div>';

            roomsEl.querySelectorAll('[data-book-room]').forEach((b) => b.addEventListener('click', () => {
                roomSelect.value = b.dataset.bookRoom;
                updateBookingEstimate();
                bookForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }));
            roomsEl.querySelectorAll('[data-wish]').forEach((b) => b.addEventListener('click', async () => {
                try {
                    const r = await api('/api/v1/wishlists/toggle', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ room_id: Number(b.dataset.wish) }) });
                    if (r.code) { swalError(errMsg(r)); return; }
                    b.innerHTML = r.data.wishlisted ? '<i class="bi bi-heart-fill"></i>' : '<i class="bi bi-heart"></i>';
                    swalSuccess(r.data.wishlisted ? 'Kamar ditambahkan ke wishlist.' : 'Kamar dihapus dari wishlist.', 'Wishlist');
                } catch (e) { swalError(e.message); }
            }));
        }
        function fillRoomSelect() {
            roomSelect.innerHTML = '<option value="">— Pilih kamar —</option>' + availableRooms.map((r) => {
                const label = r.kost_name + ' — ' + r.room_name + ' (' + money(r.price) + '/bulan' + (r.price_per_day ? ', ' + money(r.price_per_day) + '/hari' : '') + ')';
                return '<option value="' + r.id + '">' + esc(label) + '</option>';
            }).join('');
            if (presetRoom) roomSelect.value = presetRoom;
            updateBookingEstimate();
        }

        async function loadBookings() {
            bookingsEl.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            try {
                const res = await api('/api/v1/bookings');
                renderBookings(res.data || []);
            } catch (e) {
                bookingsEl.innerHTML = '<div class="alert alert-danger">' + esc(e.message) + '</div>';
            }
        }
        function renderBookings(list) {
            if (bookingsCountEl) bookingsCountEl.textContent = list.length ? list.length + ' booking' : '';
            if (!list.length) { bookingsEl.innerHTML = '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Belum ada booking.</div>'; return; }
            bookingsEl.innerHTML = '<div class="table-responsive"><table class="table align-middle table-hover"><thead><tr>' +
                '<th>Kamar</th><th>Jenis</th><th>Tanggal</th><th class="text-end">Total</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>' +
                list.map((b) => {
                    let actions = '';
                    if (b.status === 'pending') actions += '<button class="btn btn-sm btn-outline-danger me-1" data-cancel="' + b.id + '">Batalkan</button>';
                    if (b.status === 'confirmed') actions += '<button class="btn btn-sm btn-success" data-pay="' + b.id + '" data-total="' + esc(b.total_price) + '" data-rental-type="' + esc(b.rental_type) + '"><i class="bi bi-credit-card me-1"></i>Bayar</button>';
                    return '<tr><td class="fw-semibold">Kamar #' + b.room_id + '</td><td>' + (b.rental_type === 'daily' ? 'Harian' : 'Bulanan') + '</td><td class="small">' + esc(b.start_date) + ' s/d ' + esc(b.end_date) + '</td>' +
                        '<td class="text-end fw-semibold">' + money(b.total_price) + '</td><td>' + badge(b.status) + '</td><td class="text-end">' + actions + '</td></tr>';
                }).join('') + '</tbody></table></div>';

            bookingsEl.querySelectorAll('[data-cancel]').forEach((b) => b.addEventListener('click', async () => {
                const ok = await swalConfirm('Batalkan booking ini?', 'Batalkan Booking', 'Ya, Batalkan');
                if (!ok) return;
                try {
                    const res = await api('/api/v1/bookings/' + b.dataset.cancel, { method: 'DELETE' });
                    if (res.code) { swalError(errMsg(res)); return; }
                    await swalSuccess('Booking berhasil dibatalkan.');
                    loadBookings();
                } catch (e) { swalError(e.message); }
            }));
            bookingsEl.querySelectorAll('[data-pay]').forEach((b) => b.addEventListener('click', async () => {
                const rentalLabel = b.dataset.rentalType === 'daily' ? 'Harian' : 'Bulanan';
                const ok = await swalConfirm('Total yang harus dibayar: ' + money(b.dataset.total) + ' (' + rentalLabel + '). Lanjutkan?', 'Bayar Booking', 'Kirim Pembayaran');
                if (!ok) return;
                try {
                    const r = await api('/api/v1/bookings/' + b.dataset.pay + '/payments', { method: 'POST' });
                    if (r.code) { swalError(errMsg(r)); return; }
                    await swalSuccess('Pembayaran dibuat, menunggu verifikasi admin.');
                    loadBookings();
                } catch (e) { swalError(e.message); }
            }));
        }

        bookForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const payload = { room_id: Number(roomSelect.value), start_date: bookForm.start_date.value, rental_type: rentalTypeEl.value };
                if (rentalTypeEl.value === 'daily') {
                    payload.end_date = bookForm.end_date.value;
                } else {
                    payload.duration_months = Number(durationEl.value || 1);
                }
                const r = await api('/api/v1/bookings', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                if (r.code) { swalError(errMsg(r)); return; }
                await swalSuccess('Booking berhasil dibuat. Status: menunggu konfirmasi.');
                bookForm.reset();
                syncRentalTypeFields();
                loadBookings();
            } catch (err) { swalError(err.message); }
        });

        bookForm.start_date.min = new Date().toISOString().split('T')[0];
        rentalTypeEl.addEventListener('change', syncRentalTypeFields);
        [roomSelect, durationEl, bookForm.start_date, bookForm.end_date].forEach((el) => {
            el.addEventListener('change', updateBookingEstimate);
            el.addEventListener('input', updateBookingEstimate);
        });
        syncRentalTypeFields();

        loadRooms();
        loadBookings();
    })();
</script>
@endpush
