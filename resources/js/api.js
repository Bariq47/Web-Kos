// Klien API v1 TubesFramework2. Token disimpan di localStorage.
const BASE = '/api/v1';
const TOKEN_KEY = 'kos_token';
const USER_KEY = 'kos_user';

export function getToken() {
    return localStorage.getItem(TOKEN_KEY);
}

export function setAuth(token, user) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function clearAuth() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
}

export function getUser() {
    try {
        return JSON.parse(localStorage.getItem(USER_KEY));
    } catch (e) {
        return null;
    }
}

async function request(method, path, body) {
    const headers = { 'Accept': 'application/json' };
    if (body !== undefined) headers['Content-Type'] = 'application/json';

    const token = getToken();
    if (token) headers['Authorization'] = 'Bearer ' + token;

    const res = await fetch(BASE + path, {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
        const err = new Error(data.message || 'Terjadi kesalahan.');
        err.code = data.code;
        err.errors = data.errors || null;
        err.status = res.status;
        if (res.status === 401 && !path.startsWith('/auth/login') && !path.startsWith('/auth/register')) {
            clearAuth();
            if (!window.location.pathname.startsWith('/masuk')) {
                window.location.href = '/masuk';
            }
        }
        throw err;
    }

    return data;
}

export const api = {
    get: (p) => request('GET', p),
    post: (p, b) => request('POST', p, b),
    patch: (p, b) => request('PATCH', p, b),
    del: (p) => request('DELETE', p),

    // Auth
    login: (email, password) => request('POST', '/auth/login', { email, password, device_name: 'web' }),
    register: (payload) => request('POST', '/auth/register', payload),
    logout: () => request('POST', '/auth/logout'),
    me: () => request('GET', '/auth/me'),

    // Katalog publik
    kosts: (query = '') => request('GET', '/kosts' + query),
    kost: (id) => request('GET', '/kosts/' + id),
    rooms: (query = '') => request('GET', '/rooms' + query),

    // Penyewa
    bookings: () => request('GET', '/bookings'),
    book: (payload) => request('POST', '/bookings', payload),
    cancelBooking: (id) => request('DELETE', '/bookings/' + id),
    pay: (id, amount) => request('POST', '/bookings/' + id + '/payments', { amount }),
    toggleWishlist: (roomId) => request('POST', '/wishlists/toggle', { room_id: roomId }),

    // Pemilik
    myKosts: () => request('GET', '/owner/kosts'),
    createKost: (payload) => request('POST', '/owner/kosts', payload),
    updateKost: (id, payload) => request('PATCH', '/owner/kosts/' + id, payload),
    deleteKost: (id) => request('DELETE', '/owner/kosts/' + id),
    createRoom: (kostId, payload) => request('POST', '/owner/kosts/' + kostId + '/rooms', payload),
    updateRoom: (id, payload) => request('PATCH', '/owner/rooms/' + id, payload),
    deleteRoom: (id) => request('DELETE', '/owner/rooms/' + id),
    ownerBookings: () => request('GET', '/owner/bookings'),

    // Admin
    users: (role = '') => request('GET', '/admin/users' + (role ? '?role=' + role : '')),
    createUser: (payload) => request('POST', '/admin/users', payload),
    updateUser: (id, payload) => request('PATCH', '/admin/users/' + id, payload),
    deleteUser: (id) => request('DELETE', '/admin/users/' + id),
    adminKosts: () => request('GET', '/admin/kosts'),
    adminCreateKost: (payload) => request('POST', '/admin/kosts', payload),
    adminUpdateKost: (id, payload) => request('PATCH', '/admin/kosts/' + id, payload),
    adminDeleteKost: (id) => request('DELETE', '/admin/kosts/' + id),
    adminBookings: () => request('GET', '/admin/bookings'),
    confirmBooking: (id) => request('POST', '/admin/bookings/' + id + '/confirm'),
    adminPayments: (status = '') => request('GET', '/admin/payments' + (status ? '?status=' + status : '')),
    verifyPayment: (id) => request('POST', '/admin/payments/' + id + '/verify'),
};
