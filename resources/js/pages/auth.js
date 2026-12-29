import { api, setAuth } from '../api';
import { toast } from '../ui';

function errorList(errors) {
    if (!errors) return '';
    return Object.entries(errors).map(([field, msgs]) =>
        msgs.map((m) => '<div>' + field + ': ' + m + '</div>').join('')
    ).join('');
}

export function initAuth() {
    const loginPanel = document.getElementById('login-panel');
    const registerPanel = document.getElementById('register-panel');
    const tabs = document.querySelectorAll('[data-auth-tab]');

    function showTab(tab) {
        tabs.forEach((b) => b.classList.toggle('active', b.dataset.authTab === tab));
        loginPanel.classList.toggle('d-none', tab !== 'login');
        registerPanel.classList.toggle('d-none', tab !== 'register');
    }

    tabs.forEach((btn) => btn.addEventListener('click', () => showTab(btn.dataset.authTab)));

    // Buka tab Daftar bila diakses lewat /daftar.
    if (window.location.pathname.startsWith('/daftar')) showTab('register');

    // Login
    const loginForm = document.getElementById('login-form');
    const loginAlert = document.getElementById('login-alert');
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        loginAlert.innerHTML = '';
        const btn = loginForm.querySelector('button[type="submit"]');
        btn.disabled = true;
        try {
            const res = await api.login(loginForm.email.value, loginForm.password.value);
            setAuth(res.data.token, res.data.user);
            toast('Login berhasil.');
            const target = { penyewa: '/penyewa', pemilik: '/pemilik', admin: '/admin' }[res.data.user.role] || '/';
            window.location.href = target;
        } catch (err) {
            loginAlert.innerHTML = '<div class="alert alert-danger py-2 small">' + (err.message || 'Login gagal.') + '</div>';
        } finally {
            btn.disabled = false;
        }
    });

    // Register
    const registerForm = document.getElementById('register-form');
    const registerAlert = document.getElementById('register-alert');
    registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        registerAlert.innerHTML = '';
        const btn = registerForm.querySelector('button[type="submit"]');
        btn.disabled = true;
        try {
            await api.register({
                username: registerForm.username.value,
                email: registerForm.email.value,
                password: registerForm.password.value,
                password_confirmation: registerForm.password_confirmation.value,
            });
            toast('Pendaftaran berhasil. Silakan login.');
            showTab('login');
            registerForm.reset();
        } catch (err) {
            registerAlert.innerHTML = '<div class="alert alert-danger py-2 small">' +
                (errorList(err.errors) || err.message || 'Registrasi gagal.') + '</div>';
        } finally {
            btn.disabled = false;
        }
    });
}
