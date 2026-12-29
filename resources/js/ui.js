// Helper UI: format uang, toast, escape HTML, badge status, dan modal gaya SweetAlert.
import { Modal } from 'bootstrap';

export function money(value) {
    const n = Number(value || 0);
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
}

export function escapeHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

export function toast(message, type = 'success') {
    let wrap = document.getElementById('toast-wrap');
    if (!wrap) {
        wrap = document.createElement('div');
        wrap.id = 'toast-wrap';
        wrap.className = 'toast-container position-fixed top-0 end-0 p-3';
        document.body.appendChild(wrap);
    }
    const el = document.createElement('div');
    el.className = 'toast align-items-center text-bg-' + type + ' border-0 show';
    el.setAttribute('role', 'alert');
    el.innerHTML = '<div class="d-flex"><div class="toast-body">' + escapeHtml(message) +
        '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
    wrap.appendChild(el);
    setTimeout(() => { el.remove(); }, 4000);
}

export function badge(status) {
    const map = {
        pending: { label: 'Menunggu Konfirmasi', cls: 'text-bg-warning' },
        confirmed: { label: 'Dikonfirmasi', cls: 'text-bg-success' },
        cancelled: { label: 'Dibatalkan', cls: 'text-bg-secondary' },
        completed: { label: 'Selesai', cls: 'text-bg-success' },
        failed: { label: 'Gagal', cls: 'text-bg-danger' },
        paid: { label: 'Lunas', cls: 'text-bg-success' },
        admin: { label: 'Admin', cls: 'text-bg-info' },
        pemilik: { label: 'Pemilik Kost', cls: 'text-bg-info' },
        penyewa: { label: 'Penyewa', cls: 'text-bg-light border' },
    };
    const m = map[status] || { label: status, cls: 'text-bg-light' };
    return '<span class="badge rounded-pill ' + m.cls + '">' + escapeHtml(m.label) + '</span>';
}

export function availabilityBadge(available) {
    return available
        ? '<span class="badge rounded-pill text-bg-success">Tersedia</span>'
        : '<span class="badge rounded-pill text-bg-danger">Tidak Tersedia</span>';
}

export function loadingHtml() {
    return '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div>' +
        '<div class="mt-2 text-body-secondary">Memuat data…</div></div>';
}

export function emptyHtml(message) {
    return '<div class="text-center py-5 text-body-secondary"><i class="bi bi-inbox fs-1 d-block"></i>' +
        escapeHtml(message) + '</div>';
}

// ===== Modal gaya SweetAlert =====

function mountModal(html) {
    const holder = document.createElement('div');
    holder.innerHTML = html;
    document.body.appendChild(holder);
    return holder;
}

/**
 * Modal konfirmasi gaya SweetAlert. Resolve `true` bila dikonfirmasi,
 * `false` bila dibatalkan/ditutup.
 */
export function confirmBox({ title, text = '', confirmText = 'Ya, Lanjutkan', cancelText = 'Batal', icon = 'warning' }) {
    return new Promise((resolve) => {
        const tone = icon === 'danger' ? 'danger' : 'primary';
        const holder = mountModal(`
            <div class="modal fade" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content swal-modal">
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        <div class="modal-body text-center px-4 pt-4 pb-3">
                            <div class="swal-icon swal-icon-${icon}">
                                <i class="bi ${icon === 'danger' ? 'bi-exclamation-triangle-fill' : icon === 'success' ? 'bi-check-lg' : 'bi-exclamation-lg'}"></i>
                            </div>
                            <h5 class="fw-semibold mb-1">${escapeHtml(title)}</h5>
                            ${text ? '<p class="text-body-secondary mb-0">' + escapeHtml(text) + '</p>' : ''}
                        </div>
                        <div class="modal-footer justify-content-center border-0 pb-4 gap-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">${escapeHtml(cancelText)}</button>
                            <button type="button" class="btn btn-${tone}" data-confirm>${escapeHtml(confirmText)}</button>
                        </div>
                    </div>
                </div>
            </div>`);

        const modalEl = holder.querySelector('.modal');
        const modal = new Modal(modalEl);
        let result = false;

        holder.querySelector('[data-confirm]').addEventListener('click', () => {
            result = true;
            modal.hide();
        });

        modalEl.addEventListener('hidden.bs.modal', () => {
            holder.remove();
            resolve(result);
        });

        modal.show();
    });
}

function renderField(f) {
    if (f.type === 'select') {
        const opts = (f.options || []).map((o) =>
            '<option value="' + escapeHtml(o.value) + '"' + (String(o.value) === String(f.value) ? ' selected' : '') + '>' + escapeHtml(o.label) + '</option>'
        ).join('');
        return '<div class="mb-3 text-start">' +
            (f.label ? '<label class="form-label mb-1">' + escapeHtml(f.label) + '</label>' : '') +
            '<select class="form-select" name="' + escapeHtml(f.name) + '">' + opts + '</select></div>';
    }
    if (f.type === 'checkbox') {
        return '<div class="form-check text-start mb-3">' +
            '<input class="form-check-input" type="checkbox" name="' + escapeHtml(f.name) + '"' + (f.value ? ' checked' : '') + '>' +
            '<label class="form-check-label">' + escapeHtml(f.label || '') + '</label></div>';
    }
    return '<div class="mb-3 text-start">' +
        (f.label ? '<label class="form-label mb-1">' + escapeHtml(f.label) + '</label>' : '') +
        '<input type="' + (f.type || 'text') + '" class="form-control" name="' + escapeHtml(f.name) + '" value="' + escapeHtml(f.value ?? '') + '">' +
        '</div>';
}

/**
 * Modal form gaya SweetAlert. `fields` = [{ name, label, type, value, options }].
 * Resolve objek nilai per field, atau `null` bila dibatalkan/ditutup.
 */
export function formBox({ title, fields = [], submitText = 'Simpan', icon = 'info' }) {
    return new Promise((resolve) => {
        const holder = mountModal(`
            <div class="modal fade" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content swal-modal">
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        <div class="modal-body px-4 pt-4 pb-2">
                            <div class="text-center mb-3">
                                <div class="swal-icon swal-icon-${icon}"><i class="bi bi-pencil-square"></i></div>
                                <h5 class="fw-semibold mb-0">${escapeHtml(title)}</h5>
                            </div>
                            <form data-swal-form>${fields.map(renderField).join('')}</form>
                        </div>
                        <div class="modal-footer justify-content-center border-0 pb-4 gap-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" form="swal-submit" class="btn btn-primary">${escapeHtml(submitText)}</button>
                        </div>
                    </div>
                </div>
            </div>`);

        const modalEl = holder.querySelector('.modal');
        const form = holder.querySelector('[data-swal-form]');
        // Hubungkan tombol submit (di luar form) dengan form melalui atribut `form`.
        form.id = 'swal-submit';

        const modal = new Modal(modalEl);
        let result = null;

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const values = {};
            fields.forEach((f) => {
                const el = form.elements[f.name];
                if (el) values[f.name] = f.type === 'checkbox' ? el.checked : el.value;
            });
            result = values;
            modal.hide();
        });

        modalEl.addEventListener('hidden.bs.modal', () => {
            holder.remove();
            resolve(result);
        });

        modal.show();
    });
}
