import { api, getUser } from '../api';
import { money, escapeHtml, badge, loadingHtml, emptyHtml, toast, confirmBox, formBox } from '../ui';

export function initPenyewa() {
    const user = getUser();
    if (!user || user.role !== 'penyewa') {
        window.location.href = '/masuk';
        return;
    }

    const roomsEl = document.getElementById('rooms-list');
    const bookingsEl = document.getElementById('bookings-list');
    const bookForm = document.getElementById('book-form');
    const roomSelect = document.getElementById('room-select');
    const roomsCountEl = document.getElementById('rooms-count');
    const bookingsCountEl = document.getElementById('bookings-count');
    const presetRoom = new URLSearchParams(window.location.search).get('book');

    let availableRooms = [];

    async function loadRooms() {
        roomsEl.innerHTML = loadingHtml();
        try {
            const res = await api.kosts();
            availableRooms = [];
            (res.data || []).forEach((k) => {
                (k.rooms || []).forEach((r) => {
                    if (r.availability) availableRooms.push({ ...r, kost_name: k.name, photo_url: k.photo_url });
                });
            });
            renderRooms();
            fillRoomSelect();
        } catch (e) {
            roomsEl.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
        }
    }

    function renderRooms() {
        if (roomsCountEl) roomsCountEl.textContent = availableRooms.length ? availableRooms.length + ' kamar tersedia' : '';
        if (!availableRooms.length) {
            roomsEl.innerHTML = emptyHtml('Tidak ada kamar tersedia saat ini.');
            return;
        }
        roomsEl.innerHTML = '<div class="row g-4">' + availableRooms.map((r) =>
            '<div class="col-md-6 col-lg-4">' +
            '<div class="card h-100 border-0 shadow-sm room-card">' +
            (r.photo_url
                ? '<img src="' + escapeHtml(r.photo_url) + '" class="card-img-top" alt="' + escapeHtml(r.kost_name) + '" style="height: 170px; object-fit: cover;">'
                : '<div class="d-flex align-items-center justify-content-center bg-body-secondary" style="height: 170px;"><i class="bi bi-house fs-1 text-secondary"></i></div>') +
            '<div class="card-body d-flex flex-column">' +
            '<div class="text-body-secondary small mb-1"><i class="bi bi-building me-1"></i>' + escapeHtml(r.kost_name) + '</div>' +
            '<h6 class="fw-bold mb-1">' + escapeHtml(r.room_name) + '</h6>' +
            '<div class="d-flex align-items-center justify-content-between mb-3">' +
            '<div><span class="text-warning fw-bold fs-5">' + money(r.price) + '</span><span class="text-body-secondary small">/bulan</span></div>' +
            badge('confirmed') +
            '</div>' +
            '<div class="d-flex gap-2 mt-auto">' +
            '<button class="btn btn-primary btn-sm flex-grow-1" data-book-room="' + r.id + '"><i class="bi bi-calendar-plus me-1"></i>Booking</button>' +
            '<button class="btn btn-outline-secondary btn-sm" data-wish="' + r.id + '" title="Wishlist"><i class="bi bi-heart"></i></button>' +
            '</div></div></div></div>'
        ).join('') + '</div>';

        roomsEl.querySelectorAll('[data-book-room]').forEach((b) => b.addEventListener('click', () => {
            roomSelect.value = b.dataset.bookRoom;
            bookForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }));
        roomsEl.querySelectorAll('[data-wish]').forEach((b) => b.addEventListener('click', async () => {
            try {
                const r = await api.toggleWishlist(Number(b.dataset.wish));
                b.innerHTML = r.data.wishlisted ? '<i class="bi bi-heart-fill"></i>' : '<i class="bi bi-heart"></i>';
                toast(r.data.wishlisted ? 'Ditambahkan ke wishlist.' : 'Dihapus dari wishlist.');
            } catch (e) { toast(e.message, 'danger'); }
        }));
    }

    function fillRoomSelect() {
        roomSelect.innerHTML = '<option value="">— Pilih kamar —</option>' + availableRooms.map((r) =>
            '<option value="' + r.id + '">' + escapeHtml(r.kost_name + ' — ' + r.room_name + ' (' + money(r.price) + ')') + '</option>'
        ).join('');
        if (presetRoom) roomSelect.value = presetRoom;
    }

    async function loadBookings() {
        bookingsEl.innerHTML = loadingHtml();
        try {
            const res = await api.bookings();
            renderBookings(res.data || []);
        } catch (e) {
            bookingsEl.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
        }
    }

    function renderBookings(list) {
        if (bookingsCountEl) bookingsCountEl.textContent = list.length ? list.length + ' booking' : '';
        if (!list.length) {
            bookingsEl.innerHTML = emptyHtml('Belum ada booking. Pilih kamar di atas untuk membuat booking.');
            return;
        }
        bookingsEl.innerHTML = '<div class="table-responsive"><table class="table align-middle"><thead><tr>' +
            '<th>Kamar</th><th>Tanggal</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>' +
            list.map((b) => {
                let actions = '';
                if (b.status === 'pending') actions += '<button class="btn btn-sm btn-outline-danger me-1" data-cancel="' + b.id + '">Batalkan</button>';
                if (b.status === 'confirmed') actions += '<button class="btn btn-sm btn-success" data-pay="' + b.id + '"><i class="bi bi-credit-card me-1"></i>Bayar</button>';
                return '<tr><td class="fw-semibold">Kamar #' + b.room_id + '</td><td class="small">' + escapeHtml(b.start_date) + ' s/d ' + escapeHtml(b.end_date) + '</td>' +
                    '<td>' + badge(b.status) + '</td><td class="text-end">' + actions + '</td></tr>';
            }).join('') + '</tbody></table></div>';

        bookingsEl.querySelectorAll('[data-cancel]').forEach((b) => b.addEventListener('click', async () => {
            const ok = await confirmBox({
                title: 'Batalkan Booking?',
                text: 'Booking ini akan diubah statusnya menjadi "Dibatalkan".',
                confirmText: 'Ya, Batalkan',
                icon: 'danger',
            });
            if (!ok) return;
            try { await api.cancelBooking(Number(b.dataset.cancel)); toast('Booking dibatalkan.'); loadBookings(); }
            catch (e) { toast(e.message, 'danger'); }
        }));
        bookingsEl.querySelectorAll('[data-pay]').forEach((b) => b.addEventListener('click', async () => {
            const values = await formBox({
                title: 'Bayar Booking',
                fields: [{ name: 'amount', label: 'Nominal pembayaran (Rp)', type: 'number' }],
                submitText: 'Bayar',
            });
            if (!values) return;
            try { await api.pay(Number(b.dataset.pay), values.amount); toast('Pembayaran dibuat, menunggu verifikasi admin.'); loadBookings(); }
            catch (e) { toast(e.message, 'danger'); }
        }));
    }

    bookForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await api.book({
                room_id: Number(roomSelect.value),
                start_date: bookForm.start_date.value,
                end_date: bookForm.end_date.value,
            });
            toast('Booking dibuat, status pending.');
            bookForm.reset();
            loadBookings();
        } catch (err) {
            toast(err.errors ? Object.values(err.errors).flat().join(' ') : err.message, 'danger');
        }
    });

    bookForm.start_date.min = new Date().toISOString().split('T')[0];

    loadRooms();
    loadBookings();
}
