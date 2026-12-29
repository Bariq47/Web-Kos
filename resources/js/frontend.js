import { initNavbar } from './navbar';
import { initLanding } from './pages/landing';
import { initKostDetail } from './pages/kost-detail';
import { initAuth } from './pages/auth';
import { initPenyewa } from './pages/penyewa';
import { initPemilik } from './pages/pemilik';
import { initAdmin } from './pages/admin';

const pages = {
    landing: initLanding,
    'kost-detail': initKostDetail,
    login: initAuth,
    register: initAuth,
    penyewa: initPenyewa,
    pemilik: initPemilik,
    admin: initAdmin,
};

function ready(fn) {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fn);
    } else {
        fn();
    }
}

ready(() => {
    initNavbar();
    const page = document.body.dataset.page;
    if (page && pages[page]) pages[page]();
});
