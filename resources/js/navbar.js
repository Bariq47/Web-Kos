import { getUser, clearAuth, api } from './api';
import { escapeHtml } from './ui';

const DASHBOARD_BY_ROLE = {
    penyewa: '/penyewa',
    pemilik: '/pemilik',
    admin: '/admin',
};

export function initNavbar() {
    const el = document.getElementById('navbar-auth');
    if (!el) return;

    const user = getUser();

    if (!user) {
        el.innerHTML =
            '<a href="/masuk" class="btn btn-outline-secondary btn-sm">Login</a> ' +
            '<a href="/daftar" class="btn btn-primary btn-sm">Daftar</a>';
        return;
    }

    const roleLabel = { admin: 'Admin', pemilik: 'Pemilik Kost', penyewa: 'Penyewa' }[user.role] || user.role;
    const dashboard = DASHBOARD_BY_ROLE[user.role] || '/';
    el.innerHTML =
        '<span class="small text-body-secondary d-none d-md-inline">' + escapeHtml(user.username || user.email) +
        ' · <span class="text-body fw-semibold">' + escapeHtml(roleLabel) + '</span></span> ' +
        '<a href="' + dashboard + '" class="btn btn-primary btn-sm">Dashboard</a> ' +
        '<button type="button" class="btn btn-outline-secondary btn-sm" id="nav-logout">Logout</button>';

    document.getElementById('nav-logout').addEventListener('click', async () => {
        try { await api.logout(); } catch (e) { /* token mungkin sudah kadaluarsa */ }
        clearAuth();
        window.location.href = '/';
    });
}
