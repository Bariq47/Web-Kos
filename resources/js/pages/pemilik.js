import { api, getUser } from '../api';
import { money, escapeHtml, badge, availabilityBadge, loadingHtml, emptyHtml, toast, confirmBox, formBox } from '../ui';

let kostsCache = [];

export function initPemilik() {
    const user = getUser();
    if (!user || user.role !== 'pemilik') {
        window.location.href = '/masuk';
        return;
    }

    const listEl = document.getElementById('kost-own-list');
    const bookingsEl = document.getElementById('owner-bookings');
    const addForm = document.getElementById('add-kost-form');

    async function loadKosts() {
        listEl.innerHTML = loadingHtml();
        try {
            const res = await api.myKosts();
            kostsCache = res.data || [];
            render(kostsCache);
        } catch (e) {
            listEl.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
        }
    }

    function render(kosts) {
        if (!kosts.length) {
            listEl.innerHTML = emptyHtml('Belum ada kost. Tambahkan kost pertama Anda.');
            return;
        }
        listEl.innerHTML = kosts.map((k) => `
            <div class="col-12"><div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="mb-1">${escapeHtml(k.name)}</h5>
                            <div class="text-body-secondary small"><i class="bi bi-geo-alt me-1"></i>${escapeHtml(k.address)}</div>
                            <div class="small mt-1">${escapeHtml(k.description)}</div>
                        </div>
                        <div class="text-nowrap">
                            <button class="btn btn-sm btn-outline-primary" data-edit-kost="${k.id}">Edit</button>
                            <button class="btn btn-sm btn-outline-danger" data-del-kost="${k.id}">Hapus</button>
                        </div>
                    </div>
                    <hr>
                    <h6 class="mb-2">Kamar</h6>
                    <div class="table-responsive"><table class="table table-sm align-middle">
                        <tbody>
                        ${(k.rooms || []).map((r) => `<tr>
                            <td>${escapeHtml(r.room_name)}</td>
                            <td>${money(r.price)}</td>
                            <td>${availabilityBadge(r.availability)}</td>
                            <td class="text-end"><button class="btn btn-sm btn-outline-danger" data-del-room="${r.id}">Hapus</button></td>
                        </tr>`).join('') || '<tr><td class="text-body-secondary">Belum ada kamar.</td></tr>'}
                        </tbody>
                    </table></div>
                    <button class="btn btn-sm btn-outline-secondary" data-add-room="${k.id}">+ Tambah Kamar</button>
                </div>
            </div></div>
        `).join('');

        listEl.querySelectorAll('[data-edit-kost]').forEach((b) => b.addEventListener('click', () => editKost(Number(b.dataset.editKost))));
        listEl.querySelectorAll('[data-del-kost]').forEach((b) => b.addEventListener('click', () => delKost(Number(b.dataset.delKost))));
        listEl.querySelectorAll('[data-del-room]').forEach((b) => b.addEventListener('click', () => delRoom(Number(b.dataset.delRoom))));
        listEl.querySelectorAll('[data-add-room]').forEach((b) => b.addEventListener('click', () => addRoom(Number(b.dataset.addRoom))));
    }

    async function editKost(id) {
        const k = kostsCache.find((x) => x.id === id);
        if (!k) return;
        const values = await formBox({
            title: 'Edit Kost',
            fields: [
                { name: 'name', label: 'Nama Kost', type: 'text', value: k.name },
                { name: 'address', label: 'Alamat', type: 'text', value: k.address },
                { name: 'description', label: 'Deskripsi', type: 'text', value: k.description },
            ],
        });
        if (!values) return;
        try {
            await api.updateKost(id, values);
            toast('Kost diperbarui.');
            loadKosts();
        } catch (e) { toast(e.message, 'danger'); }
    }

    async function delKost(id) {
        const k = kostsCache.find((x) => x.id === id);
        const ok = await confirmBox({
            title: 'Hapus Kost?',
            text: 'Kost "' + (k ? k.name : '') + '" beserta seluruh kamarnya akan dihapus permanen.',
            confirmText: 'Ya, Hapus',
            icon: 'danger',
        });
        if (!ok) return;
        try {
            await api.deleteKost(id);
            toast('Kost dihapus.');
            loadKosts();
        } catch (e) { toast(e.message, 'danger'); }
    }

    async function delRoom(id) {
        const ok = await confirmBox({
            title: 'Hapus Kamar?',
            text: 'Kamar ini akan dihapus permanen.',
            confirmText: 'Ya, Hapus',
            icon: 'danger',
        });
        if (!ok) return;
        try {
            await api.deleteRoom(id);
            toast('Kamar dihapus.');
            loadKosts();
        } catch (e) { toast(e.message, 'danger'); }
    }

    async function addRoom(kostId) {
        const values = await formBox({
            title: 'Tambah Kamar',
            fields: [
                { name: 'room_name', label: 'Nama Kamar', type: 'text' },
                { name: 'price', label: 'Harga per bulan', type: 'number' },
                { name: 'availability', label: 'Ketersediaan', type: 'select', value: 'true', options: [
                    { label: 'Tersedia', value: 'true' },
                    { label: 'Tidak Tersedia', value: 'false' },
                ] },
            ],
        });
        if (!values) return;
        try {
            await api.createRoom(kostId, {
                room_name: values.room_name,
                price: values.price,
                availability: values.availability === 'true',
            });
            toast('Kamar ditambahkan.');
            loadKosts();
        } catch (e) { toast(e.message, 'danger'); }
    }

    addForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            await api.createKost({
                name: addForm.name.value,
                address: addForm.address.value,
                description: addForm.description.value,
            });
            toast('Kost ditambahkan.');
            addForm.reset();
            loadKosts();
        } catch (err) {
            toast(err.errors ? Object.values(err.errors).flat().join(' ') : err.message, 'danger');
        }
    });

    async function loadBookings() {
        bookingsEl.innerHTML = loadingHtml();
        try {
            const res = await api.ownerBookings();
            const list = res.data || [];
            bookingsEl.innerHTML = !list.length ? emptyHtml('Belum ada booking masuk.') :
                '<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Kamar</th><th>Penyewa</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>' +
                list.map((b) => `<tr><td>Kamar #${b.room_id}</td><td>Penyewa #${b.user_id}</td><td>${escapeHtml(b.start_date)} s/d ${escapeHtml(b.end_date)}</td><td>${badge(b.status)}</td></tr>`).join('') +
                '</tbody></table></div>';
        } catch (e) {
            bookingsEl.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
        }
    }

    loadKosts();
    loadBookings();
}
