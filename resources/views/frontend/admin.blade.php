@extends('layouts.site')

@section('page', 'admin')
@section('title', 'Dashboard Admin — Website Kos')

@section('content')
    <div class="bg-body-tertiary border-bottom">
        <div class="container py-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="max-width: 1280px;">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-shield-check fs-4"></i>
                </div>
                <div>
                    <h1 class="h4 fw-bold mb-0">Dashboard Admin</h1>
                    <p class="text-body-secondary small mb-0">Kelola user, kost, booking, dan pembayaran.</p>
                </div>
            </div>
            <a href="/" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house me-1"></i>Beranda</a>
        </div>
    </div>

    <div class="container py-4" style="max-width: 1280px;">
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small fw-semibold">Perlu Konfirmasi</div>
                        <div class="h3 fw-bold text-warning mb-0" id="stat-pending-booking">0</div>
                        <div class="small text-body-secondary">Booking pending</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small fw-semibold">Verifikasi Pembayaran</div>
                        <div class="h3 fw-bold text-primary mb-0" id="stat-pending-payment">0</div>
                        <div class="small text-body-secondary">Pembayaran pending</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small fw-semibold">Total Pengguna</div>
                        <div class="h3 fw-bold text-body-emphasis mb-0" id="stat-users">0</div>
                        <div class="small text-body-secondary">Akun terdaftar</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-body-secondary small fw-semibold">Total Kost</div>
                        <div class="h3 fw-bold text-body-emphasis mb-0" id="stat-kosts">0</div>
                        <div class="small text-body-secondary">Kost terdaftar</div>
                    </div>
                </div>
            </div>
        </div>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-person-plus text-primary"></i> Tambah User
            </div>
            <div class="card-body">
                <form id="add-user-form" class="row g-3" novalidate>
                    <div class="col-md-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" class="form-control" name="password_confirmation" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Role</label>
                        <select class="form-select" name="role" required>
                            <option value="penyewa">Penyewa</option>
                            <option value="pemilik">Pemilik</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah User</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-house-add text-primary"></i> Tambah Kost
            </div>
            <div class="card-body">
                <form id="add-admin-kost-form" class="row g-3" novalidate>
                    <div class="col-md-3">
                        <label class="form-label">Nama Kost</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Alamat</label>
                        <input type="text" class="form-control" name="address" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Deskripsi</label>
                        <input type="text" class="form-control" name="description" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Pemilik</label>
                        <select class="form-select" name="owner_id" id="admin-kost-owner"></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Foto Kost <span class="text-body-secondary">(opsional)</span></label>
                        <input type="file" class="form-control" name="photo" accept="image/*">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Kost</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-people text-primary"></i> Daftar User
            </div>
            <div class="card-body"><div id="admin-users"></div></div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-buildings text-primary"></i> Daftar Kost
            </div>
            <div class="card-body"><div id="admin-kosts"></div></div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-calendar-check text-primary"></i> Daftar Booking
            </div>
            <div class="card-body"><div id="admin-bookings"></div></div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-cash-coin text-primary"></i> Daftar Pembayaran
            </div>
            <div class="card-body"><div id="admin-payments"></div></div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var user = null;
        try { user = JSON.parse(localStorage.getItem('kos_user')); } catch (e) {}
        if (!user || user.role !== 'admin') { window.location.href = '/masuk'; return; }
        var token = localStorage.getItem('kos_token');

        function money(v) { return 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID'); }
        function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
        function badge(s) { return '<span class="badge rounded-pill ' + ({ pending: 'text-bg-warning', confirmed: 'text-bg-success', cancelled: 'text-bg-secondary', completed: 'text-bg-success', paid: 'text-bg-success' }[s] || 'text-bg-light') + '">' + ({ pending: 'Menunggu Konfirmasi', confirmed: 'Dikonfirmasi', cancelled: 'Dibatalkan', completed: 'Selesai', paid: 'Lunas' }[s] || s) + '</span>'; }
        function errMsg(res) { return res.errors ? Object.values(res.errors).flat().join(' ') : (res.message || 'Terjadi kesalahan.'); }
        function api(url, opts) {
            opts = opts || {};
            opts.headers = Object.assign({ 'Accept': 'application/json', 'Authorization': 'Bearer ' + token }, opts.headers || {});
            return fetch(url, opts).then((r) => r.json());
        }

        var usersCache = [];

        async function loadUsers() {
            var el = document.getElementById('admin-users');
            var ownerSelect = document.getElementById('admin-kost-owner');
            el.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            try {
                const res = await api('/api/v1/admin/users');
                usersCache = res.data || [];
                const statUsers = document.getElementById('stat-users');
                if (statUsers) statUsers.textContent = usersCache.length;
                el.innerHTML = !usersCache.length ? '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Belum ada user.</div>' :
                    '<div class="table-responsive"><table class="table align-middle table-hover"><thead><tr><th>Username</th><th>Email</th><th>Role</th><th class="text-end">Aksi</th></tr></thead><tbody>' +
                    usersCache.map((u) => `<tr><td>${esc(u.username)}</td><td>${esc(u.email)}</td><td>${badge(u.role)}</td><td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit-user="${u.id}">Edit</button> <button class="btn btn-sm btn-outline-danger" data-del-user="${u.id}">Hapus</button></td></tr>`).join('') + '</tbody></table></div>';
                el.querySelectorAll('[data-edit-user]').forEach((b) => b.addEventListener('click', () => editUser(Number(b.dataset.editUser))));
                el.querySelectorAll('[data-del-user]').forEach((b) => b.addEventListener('click', () => delUser(Number(b.dataset.delUser))));

                if (ownerSelect) {
                    const pemilik = usersCache.filter((u) => u.role === 'pemilik');
                    ownerSelect.innerHTML = '<option value="">— Tanpa pemilik —</option>' + pemilik.map((u) => '<option value="' + u.id + '">' + esc(u.username) + '</option>').join('');
                }
            } catch (e) { el.innerHTML = '<div class="alert alert-danger">' + esc(e.message) + '</div>'; }
        }

        async function editUser(id) {
            const u = usersCache.find((x) => x.id === id);
            if (!u) return;
            const { value: form } = await Swal.fire({
                title: 'Edit User',
                html:
                    '<div class="text-start">' +
                    '<label class="form-label mt-1">Username</label><input id="swal-u-username" class="form-control" value="' + esc(u.username) + '">' +
                    '<label class="form-label mt-2">Email</label><input id="swal-u-email" type="email" class="form-control" value="' + esc(u.email) + '">' +
                    '<label class="form-label mt-2">Role</label><select id="swal-u-role" class="form-select">' +
                    '<option value="penyewa"' + (u.role === 'penyewa' ? ' selected' : '') + '>Penyewa</option>' +
                    '<option value="pemilik"' + (u.role === 'pemilik' ? ' selected' : '') + '>Pemilik</option>' +
                    '<option value="admin"' + (u.role === 'admin' ? ' selected' : '') + '>Admin</option>' +
                    '</select></div>',
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: 'Simpan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0d6efd',
                preConfirm: () => ({
                    username: document.getElementById('swal-u-username').value,
                    email: document.getElementById('swal-u-email').value,
                    role: document.getElementById('swal-u-role').value,
                })
            });
            if (!form) return;
            try {
                const res = await api('/api/v1/admin/users/' + id, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(form) });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Data user berhasil diperbarui.');
                loadUsers();
            } catch (e) { swalError(e.message); }
        }

        async function delUser(id) {
            const u = usersCache.find((x) => x.id === id);
            const ok = await swalConfirm('Hapus user "' + (u ? u.username : '') + '"? Tindakan ini tidak bisa dibatalkan.', 'Hapus User', 'Ya, Hapus');
            if (!ok) return;
            try {
                const res = await api('/api/v1/admin/users/' + id, { method: 'DELETE' });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('User berhasil dihapus.');
                loadUsers();
            } catch (e) { swalError(e.message); }
        }

        async function loadKosts() {
            var el = document.getElementById('admin-kosts');
            el.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            try {
                const res = await api('/api/v1/admin/kosts');
                const list = res.data || [];
                const statKosts = document.getElementById('stat-kosts');
                if (statKosts) statKosts.textContent = list.length;
                el.innerHTML = !list.length ? '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Belum ada kost.</div>' :
                    '<div class="table-responsive"><table class="table align-middle table-hover"><thead><tr><th>Foto</th><th>Nama</th><th>Alamat</th><th>Pemilik</th><th class="text-end">Aksi</th></tr></thead><tbody>' +
                    list.map((k) => `<tr><td>${k.photo_url ? '<img src="' + esc(k.photo_url) + '" alt="' + esc(k.name) + '" class="rounded border" style="width:64px;height:48px;object-fit:cover;">' : '<span class="text-body-secondary small">—</span>'}</td><td>${esc(k.name)}</td><td>${esc(k.address)}</td><td>${k.owner_id ? '#' + k.owner_id : '<span class="text-body-secondary">—</span>'}</td><td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit-akost="${k.id}">Assign Pemilik</button> <button class="btn btn-sm btn-outline-danger" data-del-akost="${k.id}">Hapus</button></td></tr>`).join('') + '</tbody></table></div>';
                el.querySelectorAll('[data-edit-akost]').forEach((b) => b.addEventListener('click', () => assignOwner(Number(b.dataset.editAkost))));
                el.querySelectorAll('[data-del-akost]').forEach((b) => b.addEventListener('click', () => delKost(Number(b.dataset.delAkost))));
            } catch (e) { el.innerHTML = '<div class="alert alert-danger">' + esc(e.message) + '</div>'; }
        }

        async function assignOwner(kostId) {
            const pemilik = usersCache.filter((u) => u.role === 'pemilik');
            const inputOptions = { '': '— Tanpa pemilik —' };
            pemilik.forEach((u) => { inputOptions[String(u.id)] = u.username + ' (ID ' + u.id + ')'; });
            const { value, isConfirmed } = await Swal.fire({
                title: 'Assign Pemilik',
                input: 'select',
                inputOptions: inputOptions,
                inputPlaceholder: 'Pilih pemilik',
                showCancelButton: true,
                confirmButtonText: 'Simpan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0d6efd',
            });
            if (!isConfirmed) return;
            const ownerId = value === '' ? null : Number(value);
            try {
                const res = await api('/api/v1/admin/kosts/' + kostId, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ owner_id: ownerId }) });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Pemilik kost berhasil diperbarui.');
                loadKosts();
            } catch (e) { swalError(e.message); }
        }

        async function delKost(id) {
            const ok = await swalConfirm('Hapus kost ini? Data terkait akan ikut terhapus.', 'Hapus Kost', 'Ya, Hapus');
            if (!ok) return;
            try {
                const res = await api('/api/v1/admin/kosts/' + id, { method: 'DELETE' });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Kost berhasil dihapus.');
                loadKosts();
            } catch (e) { swalError(e.message); }
        }

        async function loadBookings() {
            var el = document.getElementById('admin-bookings');
            el.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            try {
                const res = await api('/api/v1/admin/bookings');
                const list = res.data || [];
                const statBooking = document.getElementById('stat-pending-booking');
                if (statBooking) statBooking.textContent = list.filter((b) => b.status === 'pending').length;
                el.innerHTML = !list.length ? '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Belum ada booking.</div>' :
                    '<div class="table-responsive"><table class="table align-middle table-hover"><thead><tr><th>Kamar</th><th>Penyewa</th><th>Status</th><th>Aksi</th></tr></thead><tbody>' +
                    list.map((b) => `<tr><td>Kamar #${b.room_id}</td><td>Penyewa #${b.user_id}</td><td>${badge(b.status)}</td><td>${b.status === 'pending' ? '<button class="btn btn-sm btn-success" data-confirm="' + b.id + '">Konfirmasi</button>' : ''}</td></tr>`).join('') + '</tbody></table></div>';
                el.querySelectorAll('[data-confirm]').forEach((b) => b.addEventListener('click', async () => {
                    const ok = await swalConfirm('Konfirmasi booking ini?', 'Konfirmasi Booking', 'Ya, Konfirmasi');
                    if (!ok) return;
                    try {
                        const res = await api('/api/v1/admin/bookings/' + b.dataset.confirm + '/confirm', { method: 'POST' });
                        if (res.code) { swalError(errMsg(res)); return; }
                        await swalSuccess('Booking berhasil dikonfirmasi.');
                        loadBookings();
                    } catch (e) { swalError(e.message); }
                }));
            } catch (e) { el.innerHTML = '<div class="alert alert-danger">' + esc(e.message) + '</div>'; }
        }

        async function loadPayments() {
            var el = document.getElementById('admin-payments');
            el.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            try {
                const res = await api('/api/v1/admin/payments');
                const list = res.data || [];
                const statPayment = document.getElementById('stat-pending-payment');
                if (statPayment) statPayment.textContent = list.filter((p) => p.status === 'pending').length;
                el.innerHTML = !list.length ? '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>Belum ada pembayaran.</div>' :
                    '<div class="table-responsive"><table class="table align-middle table-hover"><thead><tr><th>Booking</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>' +
                    list.map((p) => `<tr><td>Booking #${p.booking_id}</td><td>${money(p.amount)}</td><td>${badge(p.status)}</td><td>${p.status === 'pending' ? '<button class="btn btn-sm btn-success" data-verify="' + p.id + '">Verifikasi</button>' : ''}</td></tr>`).join('') + '</tbody></table></div>';
                el.querySelectorAll('[data-verify]').forEach((b) => b.addEventListener('click', async () => {
                    const ok = await swalConfirm('Verifikasi pembayaran ini?', 'Verifikasi Pembayaran', 'Ya, Verifikasi');
                    if (!ok) return;
                    try {
                        const res = await api('/api/v1/admin/payments/' + b.dataset.verify + '/verify', { method: 'POST' });
                        if (res.code) { swalError(errMsg(res)); return; }
                        await swalSuccess('Pembayaran berhasil diverifikasi.');
                        loadPayments();
                    } catch (e) { swalError(e.message); }
                }));
            } catch (e) { el.innerHTML = '<div class="alert alert-danger">' + esc(e.message) + '</div>'; }
        }

        document.getElementById('add-user-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const f = e.target;
            try {
                const res = await api('/api/v1/admin/users', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ username: f.username.value, email: f.email.value, password: f.password.value, password_confirmation: f.password_confirmation.value, role: f.role.value }) });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('User berhasil ditambahkan.');
                f.reset();
                loadUsers();
            } catch (err) { swalError(err.message); }
        });

        document.getElementById('add-admin-kost-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const f = e.target;
            try {
                const fd = new FormData(f);
                // normalize owner_id kosong
                if (!f.owner_id.value) fd.delete('owner_id');
                const res = await api('/api/v1/admin/kosts', { method: 'POST', body: fd });
                if (res.code) { swalError(errMsg(res)); return; }
                await swalSuccess('Kost berhasil ditambahkan.');
                f.reset();
                loadKosts();
            } catch (err) { swalError(err.message); }
        });

        loadUsers();
        loadKosts();
        loadBookings();
        loadPayments();
    })();
</script>
@endpush
