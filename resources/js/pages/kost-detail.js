import { api, getUser } from '../api';
import { money, escapeHtml, availabilityBadge, loadingHtml, toast } from '../ui';

export function initKostDetail() {
    const wrap = document.getElementById('kost-detail');
    const id = wrap ? wrap.dataset.kostId : null;
    if (!wrap || !id) return;

    const user = getUser();

    async function load() {
        wrap.innerHTML = loadingHtml();
        try {
            const res = await api.kost(id);
            render(res.data);
        } catch (e) {
            wrap.innerHTML = '<div class="alert alert-danger">' + escapeHtml(e.message) + '</div>';
        }
    }

    function render(kost) {
        const photo = kost.photo_url
            ? '<img src="' + escapeHtml(kost.photo_url) + '" class="img-fluid rounded shadow-sm" alt="' + escapeHtml(kost.name) + '">'
            : '<div class="d-flex align-items-center justify-content-center bg-body-tertiary rounded" style="height: 240px;"><i class="bi bi-house fs-1 text-secondary"></i></div>';

        const roomsHtml = (kost.rooms || []).map((room) =>
            '<div class="col-md-6 col-lg-4"><div class="card h-100 shadow-sm">' +
            '<div class="card-body">' +
            '<div class="d-flex justify-content-between align-items-start mb-2">' +
            '<h6 class="mb-0">' + escapeHtml(room.room_name) + '</h6>' +
            availabilityBadge(room.availability) +
            '</div>' +
            '<div class="text-primary fw-semibold">' + money(room.price) + '<span class="text-body-secondary small fw-normal">/bulan</span></div>' +
            (room.description ? '<div class="small text-body-secondary mt-1">' + escapeHtml(room.description) + '</div>' : '') +
            '</div>' +
            '<div class="card-footer bg-transparent border-0">' +
            '<button class="btn btn-sm ' + (room.availability ? 'btn-primary' : 'btn-secondary disabled') + '" ' +
            (room.availability ? 'data-book="' + room.id + '"' : 'disabled') + '>' +
            (room.availability ? 'Booking' : 'Tidak Tersedia') + '</button>' +
            '</div></div></div>'
        ).join('');

        wrap.innerHTML =
            '<div class="row g-4">' +
            '<div class="col-lg-5">' + photo + '</div>' +
            '<div class="col-lg-7">' +
            '<h1 class="h3 fw-bold">' + escapeHtml(kost.name) + '</h1>' +
            '<div class="text-body-secondary mb-2"><i class="bi bi-geo-alt me-1"></i>' + escapeHtml(kost.address) + '</div>' +
            '<p>' + escapeHtml(kost.description) + '</p>' +
            '</div></div>' +
            '<hr class="my-4">' +
            '<h2 class="h5 fw-bold mb-3">Daftar Kamar</h2>' +
            '<div class="row g-4">' + (roomsHtml || '<div class="col-12">' + '<p class="text-body-secondary">Belum ada kamar.</p>' + '</div>') + '</div>';

        wrap.querySelectorAll('[data-book]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!user) {
                    toast('Login dulu sebagai penyewa untuk booking.', 'warning');
                    window.location.href = '/masuk';
                    return;
                }
                if (user.role !== 'penyewa') {
                    toast('Hanya penyewa yang bisa booking.', 'warning');
                    return;
                }
                window.location.href = '/penyewa?book=' + btn.dataset.book;
            });
        });
    }

    load();
}
