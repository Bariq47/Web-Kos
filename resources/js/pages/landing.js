import { api } from '../api';
import { money, escapeHtml, loadingHtml, emptyHtml, availabilityBadge } from '../ui';

export function initLanding() {
    const listEl = document.getElementById('kost-list');
    const searchEl = document.getElementById('kost-search');
    const countEl = document.getElementById('catalog-count');
    if (!listEl) return;

    let timer = null;

    async function load(search = '') {
        listEl.innerHTML = loadingHtml();
        try {
            const q = search ? '?search=' + encodeURIComponent(search) : '';
            const res = await api.kosts(q);
            render(res.data || []);
        } catch (e) {
            listEl.innerHTML = '<div class="alert alert-danger">Gagal memuat katalog: ' + escapeHtml(e.message) + '</div>';
        }
    }

    function render(kosts) {
        if (countEl) countEl.textContent = 'Menampilkan ' + kosts.length + ' kost';
        if (!kosts.length) {
            listEl.innerHTML = emptyHtml('Kost tidak ditemukan. Coba kata kunci lain.');
            return;
        }
        listEl.innerHTML = '<div class="row g-4">' + kosts.map(card).join('') + '</div>';
    }

    function card(kost) {
        const rooms = kost.rooms || [];
        const available = rooms.filter((r) => r.availability).length;
        const price = rooms.length ? Math.min(...rooms.map((r) => Number(r.price))) : 0;
        const photo = kost.photo_url
            ? '<img src="' + escapeHtml(kost.photo_url) + '" class="card-img-top" alt="' + escapeHtml(kost.name) + '" style="height: 190px; object-fit: cover;">'
            : '<div class="d-flex align-items-center justify-content-center bg-body-secondary" style="height: 190px;"><i class="bi bi-house fs-1 text-secondary"></i></div>';

        return '<div class="col-sm-6 col-lg-4">' +
            '<div class="card h-100 shadow-sm border-0 overflow-hidden">' + photo +
            '<div class="card-body d-flex flex-column">' +
            '<div class="d-flex justify-content-between align-items-start mb-1 gap-2">' +
            '<h5 class="card-title mb-0 fw-semibold">' + escapeHtml(kost.name) + '</h5>' +
            (available > 0 ? availabilityBadge(true) : availabilityBadge(false)) +
            '</div>' +
            '<div class="text-body-secondary small mb-2"><i class="bi bi-geo-alt me-1"></i>' + escapeHtml(kost.address) + '</div>' +
            '<div class="mt-auto pt-2"><span class="text-warning fw-semibold">Mulai ' + money(price) + '</span> <span class="text-body-secondary small">/bulan</span></div>' +
            '</div>' +
            '<div class="card-footer bg-body-tertiary border-0 d-flex align-items-center justify-content-between">' +
            '<span class="small text-body-secondary">' + available + ' kamar tersedia</span>' +
            '<a href="/kost/' + kost.id + '" class="btn btn-primary btn-sm">Lihat Detail</a>' +
            '</div>' +
            '</div></div>';
    }

    searchEl.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => load(searchEl.value.trim()), 300);
    });
    const btn = document.getElementById('search-btn');
    if (btn) btn.addEventListener('click', () => load(searchEl.value.trim()));

    load();
}
