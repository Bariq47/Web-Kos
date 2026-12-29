@extends('layouts.site')

@section('page', 'login')
@section('title', 'Masuk & Daftar — Website Kos')

@section('content')
    <div class="container py-5" style="max-width: 480px;">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <ul class="nav nav-pills nav-fill mb-4" role="tablist">
                    <li class="nav-item"><button class="nav-link active" type="button" data-auth-tab="login">Login</button></li>
                    <li class="nav-item"><button class="nav-link" type="button" data-auth-tab="register">Daftar</button></li>
                </ul>

                <div id="login-panel">
                    <h1 class="h5 fw-bold mb-1">Masuk ke Website Kos</h1>
                    <p class="text-body-secondary small mb-3">Kelola booking kamar, wishlist, atau properti kost Anda.</p>
                    <div id="login-alert"></div>
                    <form id="login-form" novalidate>
                        <div class="mb-3">
                            <label for="login-email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="login-email" name="email" placeholder="nama@email.com" required autocomplete="email">
                        </div>
                        <div class="mb-3">
                            <label for="login-password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="login-password" name="password" placeholder="Masukkan password Anda" required autocomplete="current-password">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                </div>

                <div id="register-panel" class="d-none">
                    <h1 class="h5 fw-bold mb-1">Daftar Akun Penyewa</h1>
                    <p class="text-body-secondary small mb-3">Buat akun baru untuk mulai memesan kamar kost.</p>
                    <div id="register-alert"></div>
                    <form id="register-form" novalidate>
                        <div class="mb-3">
                            <label for="reg-username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="reg-username" name="username" placeholder="cth. nadia_kusuma" required autocomplete="username">
                        </div>
                        <div class="mb-3">
                            <label for="reg-email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="reg-email" name="email" placeholder="nama@email.com" required autocomplete="email">
                        </div>
                        <div class="mb-3">
                            <label for="reg-password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="reg-password" name="password" placeholder="Minimal 8 karakter" required autocomplete="new-password">
                        </div>
                        <div class="mb-3">
                            <label for="reg-confirm" class="form-label">Konfirmasi Password</label>
                            <input type="password" class="form-control" id="reg-confirm" name="password_confirmation" placeholder="Ulangi password Anda" required autocomplete="new-password">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Daftar Sekarang</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var loginPanel = document.getElementById('login-panel');
        var registerPanel = document.getElementById('register-panel');
        var tabs = document.querySelectorAll('[data-auth-tab]');

        function showTab(tab) {
            tabs.forEach((b) => b.classList.toggle('active', b.dataset.authTab === tab));
            loginPanel.classList.toggle('d-none', tab !== 'login');
            registerPanel.classList.toggle('d-none', tab !== 'register');
        }

        tabs.forEach((btn) => btn.addEventListener('click', () => showTab(btn.dataset.authTab)));

        if (window.location.pathname.startsWith('/daftar')) showTab('register');

        var loginForm = document.getElementById('login-form');
        var loginAlert = document.getElementById('login-alert');
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            loginAlert.innerHTML = '';
            const btn = loginForm.querySelector('button[type="submit"]');
            btn.disabled = true;
            try {
                const res = await fetch('/api/v1/auth/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ email: loginForm.email.value, password: loginForm.password.value, device_name: 'web' })
                }).then((r) => r.json());
                if (res.code) { swalError(res.message || 'Login gagal.', 'Login Gagal'); return; }
                localStorage.setItem('kos_token', res.data.token);
                localStorage.setItem('kos_user', JSON.stringify(res.data.user));
                const target = { penyewa: '/penyewa', pemilik: '/pemilik', admin: '/admin' }[res.data.user.role] || '/';
                window.location.href = target;
            } catch (err) {
                swalError('Terjadi kesalahan koneksi.');
            } finally {
                btn.disabled = false;
            }
        });

        var registerForm = document.getElementById('register-form');
        var registerAlert = document.getElementById('register-alert');
        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            registerAlert.innerHTML = '';
            const btn = registerForm.querySelector('button[type="submit"]');
            btn.disabled = true;
            try {
                const res = await fetch('/api/v1/auth/register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        username: registerForm.username.value,
                        email: registerForm.email.value,
                        password: registerForm.password.value,
                        password_confirmation: registerForm.password_confirmation.value,
                    })
                }).then((r) => r.json());
                if (res.code) {
                    var msg = res.message || 'Registrasi gagal.';
                    if (res.errors) msg = Object.values(res.errors).flat().join(' ');
                    swalError(msg, 'Registrasi Gagal');
                    return;
                }
                await swalSuccess('Pendaftaran berhasil. Silakan login.', 'Registrasi Berhasil');
                showTab('login');
                registerForm.reset();
            } catch (err) {
                swalError('Terjadi kesalahan koneksi.');
            } finally {
                btn.disabled = false;
            }
        });
    })();
</script>
@endpush