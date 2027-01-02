@extends('layouts.site')

@section('page', 'pemilik')
@section('title', 'Dashboard Pemilik — Website Kos')

@section('content')
    <div class="bg-body-tertiary border-bottom">
        <div class="container py-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="max-width: 1280px;">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-houses fs-4"></i>
                </div>
                <div>
                    <h1 class="h4 fw-bold mb-0">Dashboard Pemilik</h1>
                    <p class="text-body-secondary small mb-0">Kelola kost dan kamar milikmu, pantau booking masuk.</p>
                </div>
            </div>
            <a href="/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house me-1"></i>Beranda</a>
        </div>
    </div>

    <div class="container py-4" style="max-width: 1280px;">
        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-plus-circle text-primary"></i> Tambah Kost
            </div>
            <div class="card-body">
                <form id="add-kost-form" class="row g-3" novalidate>
                    <div class="col-md-4">
                        <label class="form-label">Nama Kost</label>
                        <input type="text" class="form-control" name="name" placeholder="cth. Kost Melati" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Alamat</label>
                        <input type="text" class="form-control" name="address" placeholder="cth. Jl. Melati No. 10" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Deskripsi</label>
                        <input type="text" class="form-control" name="description" placeholder="Deskripsi singkat" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Foto Kost <span class="text-body-secondary">(opsional)</span></label>
                        <input type="file" class="form-control" name="photo" accept="image/*">
                        <div class="form-text">Format gambar (JPG/PNG), maks. sesuai server.</div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Kost</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-collection text-primary"></i> Kost Saya
            </div>
            <div class="card-body">
                <div id="kost-own-list"></div>
            </div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-inbox text-primary"></i> Booking Masuk
            </div>
            <div class="card-body">
                <div id="owner-bookings"></div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var user = null;
        try { user = JSON.parse(localStorage.getItem('kos_user')); } catch (e) {}
        if (!user || user.role !== 'pemilik') { window.location.href = '/masuk'; return; }
        var token = localStorage.getItem('kos_token');

        function money(v) { return 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID'); }
        function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
        function badge(s) { return '<span class="badge rounded-pill ' + ({ pending: 'text-bg-warning', confirmed: 'text-bg-success', cancelled: 'text-bg-secondary' }[s] || 'text-bg-light') + '">' + ({ pending: 'Menunggu Konfirmasi', confirmed: 'Dikonfirmasi', cancelled: 'Dibatalkan' }[s] || s) + '</span>'; }
        function errMsg(res) { return res.errors ? Object.values(res.errors).flat().join(' ') : (res.message || 'Terjadi kesalahan.'); }
        function api(url, opts) {
            opts = opts || {};
            opts.headers = Object.assign({ 'Accept': 'application/json', 'Authorization': 'Bearer ' + token }, opts.headers || {});
            return fetch(url, opts).then((r) => r.json());
        }

        var listEl = document.getElementById('kost-own-list');
        var bookingsEl = document.getElementById('owner-bookings');
        var addForm = document.getElementById('add-kost-form');
        var kostsCache = [];

        async function loadKosts() {
            listEl.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            try {
                const res = await api('/api/v1/owner/kosts');
                kostsCache = res.data || [];
                render(kostsCache);
            } catch (e) { listEl.innerHTML = '<div class="alert alert-danger">' + esc(e.message) + '</div>'; }
        }
        function render(kosts) {
            if (!kosts.length) { listEl.innerHTML = '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Belum ada kost. Tambahkan kost pertama Anda.</div>'; return; }
            listEl.innerHTML = kosts.map((k) => `
                <div class="card shadow-sm mb-3">
                    <div class="card-body">
                        <div class="d-flex gap-3 align-items-start">
                            ${k.photo_url
                                ? `<img src="${esc(k.photo_url)}" alt="${esc(k.name)}" class="rounded border" style="width: 110px; height: 80px; object-fit: cover; flex-shrink: 0;">`
                                : `<div class="rounded border bg-body-secondary d-flex align-items-center justify-content-center text-secondary" style="width: 110px; height: 80px; flex-shrink: 0;"><i class="bi bi-image fs-4"></i></div>`}
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <h5 class="mb-1">${esc(k.name)}</h5>
                                        <div class="text-body-secondary small"><i class="bi bi-geo-alt me-1"></i>${esc(k.address)}</div>
                                        <div class="small mt-1">${esc(k.description)}</div>
                                    </div>
                                    <div class="text-nowrap">
                                        <button class="btn btn-sm btn-outline-primary" data-edit-kost="${k.id}">Edit</button>
                                        <button class="btn btn-sm btn-outline-danger" data-del-kost="${k.id}">Hapus</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <h6 class="mb-2">Kamar</h6>
                        <div class="table-responsive"><table class="table table-sm align-middle">
                            <tbody>
                            ${(k.rooms || []).map((r) => `<tr>
                                <td>${esc(r.room_name)}</td><td>${money(r.price)}<span class="text-body-secondary small">/bulan</span>${r.price_per_day ? `<div class="small text-body-secondary">${money(r.price_per_day)}/hari</div>` : ''}</td><td>${r.availability ? '<span class="badge text-bg-success">Tersedia</span>' : '<span class="badge text-bg-danger">Tidak Tersedia</span>'}</td>
                                <td class="text-end"><button class="btn btn-sm btn-outline-danger" data-del-room="${r.id}">Hapus</button></td>
                            </tr>`).join('') || '<tr><td class="text-body-secondary">Belum ada kamar.</td></tr>'}
                            </tbody></table></div>
                        <button class="btn btn-sm btn-outline-secondary" data-add-room="${k.id}">+ Tambah Kamar</button>
                    </div>
                </div>
            `).join('');

            listEl.querySelectorAll('[data-edit-kost]').forEach((b) => b.addEventListener('click', () => editKost(Number(b.dataset.editKost))));
            listEl.querySelectorAll('[data-del-kost]').forEach((b) => b.addEventListener('click', () => delKost(Number(b.dataset.delKost))));
            listEl.querySelectorAll('[data-del-room]').forEach((b) => b.addEventListener('click', () => delRoom(Number(b.dataset.delRoom))));
            listEl.querySelectorAll('[data-add-room]').forEach((b) => b.addEventListener('click', () => addRoom(Number(b.dataset.addRoom))));
        }

        async function editKost(id) {
            const k = kostsCache.find((x) => x.id === id);
            if (!k) return;
            const { value: form } = await Swal.fire({
                title: 'Edit Kost',
                width: 560,
                html:
                    '<div class="text-start">' +
                    (k.photo_url ? '<div class="mb-2"><img src="' + esc(k.photo_url) + '" alt="Foto kost" class="rounded border w-100" style="max-height:180px;object-fit:cover;"></div>' : '') +
                    '<label class="form-label mt-1">Nama Kost</label><input id="swal-k-name" class="form-control" value="' + esc(k.name) + '">' +
                    '<label class="form-label mt-2">Alamat</label><input id="swal-k-address" class="form-control" value="' + esc(k.address) + '">' +
                    '<label class="form-label mt-2">Deskripsi</label><textarea id="swal-k-desc" class="form-control" rows="2">' + esc(k.description) + '</textarea>' +
                    '<label class="form-label mt-2">Ganti Foto (opsional)</label><input id="swal-k-photo" type="file" accept="image/*" class="form-control">' +
                    '</div>',
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: 'Simpan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0d6efd',
                preConfirm: () => ({
                    name: document.getElementById('swal-k-name').value,
                    address: document.getElementById('swal-k-address').value,
                    description: document.getElementById('swal-k-desc').value,
                    photo: document.getElementById('swal-k-photo').files[0] || null,
                })
            });
            if (!form) return;
            try {
                const fd = new FormData();
                fd.append('_method', 'PATCH');
                fd.append('name', form.name);
                fd.append('address', form.address);
                fd.append('description', form.description);
                if (form.photo) fd.append('photo', form.photo);
                const res = await api('/api/v1/owner/kosts/' + id, { method: 'POST', body: fd });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Kost berhasil diperbarui.');
                loadKosts();
            } catch (e) { swalError(e.message); }
        }

        async function delKost(id) {
            const k = kostsCache.find((x) => x.id === id);
            const ok = await swalConfirm('Hapus kost "' + (k ? k.name : '') + '" beserta kamarnya?', 'Hapus Kost', 'Ya, Hapus');
            if (!ok) return;
            try {
                const res = await api('/api/v1/owner/kosts/' + id, { method: 'DELETE' });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Kost berhasil dihapus.');
                loadKosts();
            } catch (e) { swalError(e.message); }
        }

        async function delRoom(id) {
            const ok = await swalConfirm('Hapus kamar ini?', 'Hapus Kamar', 'Ya, Hapus');
            if (!ok) return;
            try {
                const res = await api('/api/v1/owner/rooms/' + id, { method: 'DELETE' });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Kamar berhasil dihapus.');
                loadKosts();
            } catch (e) { swalError(e.message); }
        }

        async function addRoom(kostId) {
            const { value: form } = await Swal.fire({
                title: 'Tambah Kamar',
                html:
                    '<div class="text-start">' +
                    '<label class="form-label mt-1">Nama Kamar</label><input id="swal-r-name" class="form-control" placeholder="cth. Kamar A1">' +
                    '<label class="form-label mt-2">Harga per Bulan (Rp)</label><input id="swal-r-price" type="number" min="0" class="form-control" placeholder="cth. 750000">' +
                    '<label class="form-label mt-2">Harga per Hari (Rp)</label><input id="swal-r-price-day" type="number" min="0" class="form-control" placeholder="cth. 100000">' +
                    '<label class="form-label mt-2">Ketersediaan</label><select id="swal-r-avail" class="form-select"><option value="1">Tersedia</option><option value="0">Tidak Tersedia</option></select>' +
                    '</div>',
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: 'Tambah',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0d6efd',
                preConfirm: () => {
                    const name = document.getElementById('swal-r-name').value.trim();
                    const price = document.getElementById('swal-r-price').value;
                    const pricePerDay = document.getElementById('swal-r-price-day').value;
                    if (!name) { Swal.showValidationMessage('Nama kamar wajib diisi.'); return false; }
                    if (price === '' || Number(price) <= 0) { Swal.showValidationMessage('Harga per bulan wajib diisi dan lebih dari 0.'); return false; }
                    if (pricePerDay === '' || Number(pricePerDay) <= 0) { Swal.showValidationMessage('Harga per hari wajib diisi dan lebih dari 0.'); return false; }
                    return { room_name: name, price: Number(price), price_per_day: Number(pricePerDay), availability: document.getElementById('swal-r-avail').value === '1' };
                }
            });
            if (!form) return;
            try {
                const res = await api('/api/v1/owner/kosts/' + kostId + '/rooms', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(form) });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Kamar berhasil ditambahkan.');
                loadKosts();
            } catch (e) { swalError(e.message); }
        }

        addForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const fd = new FormData(addForm);
                const res = await api('/api/v1/owner/kosts', { method: 'POST', body: fd });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Kost berhasil ditambahkan.');
                addForm.reset();
                loadKosts();
            } catch (err) { swalError(err.message); }
        });

        async function loadBookings() {
            bookingsEl.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            try {
                const res = await api('/api/v1/owner/bookings');
                const list = res.data || [];
                bookingsEl.innerHTML = !list.length ? '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Belum ada booking masuk.</div>' :
                    '<div class="table-responsive"><table class="table align-middle table-hover"><thead><tr><th>Kamar</th><th>Penyewa</th><th>Jenis</th><th>Tanggal</th><th class="text-end">Total</th><th>Status</th></tr></thead><tbody>' +
                    list.map((b) => `<tr><td>Kamar #${b.room_id}</td><td>Penyewa #${b.user_id}</td><td>${b.rental_type === 'daily' ? 'Harian' : 'Bulanan'}</td><td>${esc(b.start_date)} s/d ${esc(b.end_date)}</td><td class="text-end fw-semibold">${money(b.total_price)}</td><td>${badge(b.status)}</td></tr>`).join('') +
                    '</tbody></table></div>';
            } catch (e) {
                bookingsEl.innerHTML = '<div class="alert alert-danger">' + esc(e.message) + '</div>';
            }
        }

        loadKosts();
        loadBookings();
    })();
</script>
@endpush
