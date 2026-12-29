import { api, getUser } from '../api';
import { money, escapeHtml, badge, loadingHtml, emptyHtml, toast, confirmBox, formBox } from '../ui';

let usersCache = [];
let kostsCache = [];

export function initAdmin() {
    const user = getUser();
    if (!user || user.role !== 'admin') {
        window.location.href = '/masuk';
        return;
    }

    setupForms();
    loadUsers();
    loadKosts();
    loadBookings();
    loadPayments();
}

function setupForms() {
    const addUser = document.getElementById('add-user-form');
    if (addUser) addUser.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await api.createUser({
                username: addUser.username.value,
                email: addUser.email.value,
                password: addUser.password.value,
                password_confirmation: addUser.password_confirmation.value,
                role: addUser.role.value,
            });
            toast('User ditambahkan.');
            addUser.reset();
            loadUsers();
        } catch (err) {
            toast(err.errors ? Object.values(err.errors).flat().join(' ') : err.message, 'danger');
        }
    });

    const addKost = document.getElementById('add-admin-kost-form');
    if (addKost) addKost.addEventListener('submit', async (e) => {
        e.preventDefault();
        const ownerId = addKost.owner_id.value ? Number(addKost.owner_id.value) : null;
        try {
            await api.adminCreateKost({
                name: addKost.name.value,
                address: addKost.address.value,
                description: addKost.description.value,
                owner_id: ownerId,
            });
            toast('Kost ditambahkan.');
            addKost.reset();
            loadKosts();
        } catch (err) {
            toast(err.errors ? Object.values(err.errors).flat().join(' ') : err.message, 'danger');
        }
    });
}

async function loadUsers() {
    const el = document.getElementById('admin-users');
    const ownerSelect = document.getElementById('admin-kost-owner');
    el.innerHTML = loadingHtml();
    try {
        const res = await api.users();
        usersCache = res.data || [];
        const statUsers = document.getElementById('stat-users');
        if (statUsers) statUsers.textContent = usersCache.length;
        renderUsers(el);

        if (ownerSelect) {
            const pemilik = usersCache.filter((u) => u.role === 'pemilik');
            ownerSelect.innerHTML = '<option value="">— Tanpa pemilik —</option>' +
                pemilik.map((u) => '<option value="' + u.id + '">' + escapeHtml(u.username) + '</option>').join('');
        }
    } catch (e) {
        el.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
    }
}

function renderUsers(el) {
    el.innerHTML = !usersCache.length ? emptyHtml('Belum ada user.') :
        '<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Username</th><th>Email</th><th>Role</th><th class="text-end">Aksi</th></tr></thead><tbody>' +
        usersCache.map((u) => `<tr>
            <td>${escapeHtml(u.username)}</td><td>${escapeHtml(u.email)}</td><td>${badge(u.role)}</td>
            <td class="text-end">
                <button class="btn btn-sm btn-outline-primary" data-edit-user="${u.id}">Edit</button>
                <button class="btn btn-sm btn-outline-danger" data-del-user="${u.id}">Hapus</button>
            </td></tr>`).join('') + '</tbody></table></div>';

    el.querySelectorAll('[data-edit-user]').forEach((b) => b.addEventListener('click', () => editUser(Number(b.dataset.editUser))));
    el.querySelectorAll('[data-del-user]').forEach((b) => b.addEventListener('click', () => delUser(Number(b.dataset.delUser))));
}

async function editUser(id) {
    const u = usersCache.find((x) => x.id === id);
    if (!u) return;
    const values = await formBox({
        title: 'Edit User',
        fields: [
            { name: 'username', label: 'Username', type: 'text', value: u.username },
            { name: 'email', label: 'Email', type: 'email', value: u.email },
            { name: 'role', label: 'Role', type: 'select', value: u.role, options: [
                { label: 'Penyewa', value: 'penyewa' },
                { label: 'Pemilik', value: 'pemilik' },
                { label: 'Admin', value: 'admin' },
            ] },
        ],
    });
    if (!values) return;
    try {
        await api.updateUser(id, values);
        toast('User diperbarui.');
        loadUsers();
    } catch (e) { toast(e.message, 'danger'); }
}

async function delUser(id) {
    const u = usersCache.find((x) => x.id === id);
    const ok = await confirmBox({
        title: 'Hapus User?',
        text: 'User "' + (u ? u.username : '') + '" akan dihapus permanen.',
        confirmText: 'Ya, Hapus',
        icon: 'danger',
    });
    if (!ok) return;
    try {
        await api.deleteUser(id);
        toast('User dihapus.');
        loadUsers();
    } catch (e) { toast(e.message, 'danger'); }
}

async function loadKosts() {
    const el = document.getElementById('admin-kosts');
    el.innerHTML = loadingHtml();
    try {
        const res = await api.adminKosts();
        kostsCache = res.data || [];
        const statKosts = document.getElementById('stat-kosts');
        if (statKosts) statKosts.textContent = kostsCache.length;
        el.innerHTML = !kostsCache.length ? emptyHtml('Belum ada kost.') :
            '<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama</th><th>Alamat</th><th>Pemilik</th><th class="text-end">Aksi</th></tr></thead><tbody>' +
            kostsCache.map((k) => `<tr>
                <td>${escapeHtml(k.name)}</td><td>${escapeHtml(k.address)}</td>
                <td>${k.owner_id ? '#' + k.owner_id : '<span class="text-body-secondary">—</span>'}</td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-primary" data-edit-akost="${k.id}">Assign Pemilik</button>
                    <button class="btn btn-sm btn-outline-danger" data-del-akost="${k.id}">Hapus</button>
                </td></tr>`).join('') + '</tbody></table></div>';

        el.querySelectorAll('[data-edit-akost]').forEach((b) => b.addEventListener('click', () => assignOwner(Number(b.dataset.editAkost))));
        el.querySelectorAll('[data-del-akost]').forEach((b) => b.addEventListener('click', () => delKost(Number(b.dataset.delAkost))));
    } catch (e) {
        el.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
    }
}

async function assignOwner(kostId) {
    const k = kostsCache.find((x) => x.id === kostId);
    const pemilik = usersCache.filter((u) => u.role === 'pemilik');
    const values = await formBox({
        title: 'Assign Pemilik Kost',
        fields: [
            { name: 'owner_id', label: 'Pemilik', type: 'select', value: k ? k.owner_id : '', options: [
                { label: '— Tanpa pemilik —', value: '' },
                ...pemilik.map((u) => ({ label: u.username, value: String(u.id) })),
            ] },
        ],
    });
    if (!values) return;
    try {
        await api.adminUpdateKost(kostId, { owner_id: values.owner_id === '' ? null : Number(values.owner_id) });
        toast('Pemilik kost diperbarui.');
        loadKosts();
    } catch (e) { toast(e.message, 'danger'); }
}

async function delKost(id) {
    const k = kostsCache.find((x) => x.id === id);
    const ok = await confirmBox({
        title: 'Hapus Kost?',
        text: 'Kost "' + (k ? k.name : '') + '" akan dihapus permanen.',
        confirmText: 'Ya, Hapus',
        icon: 'danger',
    });
    if (!ok) return;
    try {
        await api.adminDeleteKost(id);
        toast('Kost dihapus.');
        loadKosts();
    } catch (e) { toast(e.message, 'danger'); }
}

async function loadBookings() {
    const el = document.getElementById('admin-bookings');
    el.innerHTML = loadingHtml();
    try {
        const res = await api.adminBookings();
        const list = res.data || [];
        const statBooking = document.getElementById('stat-pending-booking');
        if (statBooking) statBooking.textContent = list.filter((b) => b.status === 'pending').length;
        el.innerHTML = !list.length ? emptyHtml('Belum ada booking.') :
            '<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Kamar</th><th>Penyewa</th><th>Status</th><th>Aksi</th></tr></thead><tbody>' +
            list.map((b) => `<tr><td>Kamar #${b.room_id}</td><td>Penyewa #${b.user_id}</td><td>${badge(b.status)}</td>
                <td>${b.status === 'pending' ? '<button class="btn btn-sm btn-success" data-confirm="' + b.id + '">Konfirmasi</button>' : ''}</td></tr>`).join('') +
            '</tbody></table></div>';

        el.querySelectorAll('[data-confirm]').forEach((b) => b.addEventListener('click', () => confirmBooking(Number(b.dataset.confirm))));
    } catch (e) {
        el.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
    }
}

async function confirmBooking(id) {
    const ok = await confirmBox({
        title: 'Konfirmasi Booking?',
        text: 'Booking ini akan diubah statusnya menjadi "confirmed".',
        confirmText: 'Ya, Konfirmasi',
        icon: 'info',
    });
    if (!ok) return;
    try {
        await api.confirmBooking(id);
        toast('Booking dikonfirmasi.');
        loadBookings();
    } catch (e) { toast(e.message, 'danger'); }
}

async function loadPayments() {
    const el = document.getElementById('admin-payments');
    el.innerHTML = loadingHtml();
    try {
        const res = await api.adminPayments();
        const list = res.data || [];
        const statPayment = document.getElementById('stat-pending-payment');
        if (statPayment) statPayment.textContent = list.filter((p) => p.status === 'pending').length;
        el.innerHTML = !list.length ? emptyHtml('Belum ada pembayaran.') :
            '<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Booking</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>' +
            list.map((p) => `<tr><td>Booking #${p.booking_id}</td><td>${money(p.amount)}</td><td>${badge(p.status)}</td>
                <td>${p.status === 'pending' ? '<button class="btn btn-sm btn-success" data-verify="' + p.id + '">Verifikasi</button>' : ''}</td></tr>`).join('') +
            '</tbody></table></div>';

        el.querySelectorAll('[data-verify]').forEach((b) => b.addEventListener('click', () => verifyPayment(Number(b.dataset.verify))));
    } catch (e) {
        el.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
    }
}

async function verifyPayment(id) {
    const ok = await confirmBox({
        title: 'Verifikasi Pembayaran?',
        text: 'Pembayaran ini akan ditandai selesai dan invoice-nya menjadi "paid".',
        confirmText: 'Ya, Verifikasi',
        icon: 'info',
    });
    if (!ok) return;
    try {
        await api.verifyPayment(id);
        toast('Pembayaran diverifikasi.');
        loadPayments();
    } catch (e) { toast(e.message, 'danger'); }
}
