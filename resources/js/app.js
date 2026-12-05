/**
 * Helper global aplikasi Keuangan Pribadi.
 * Tailwind, jQuery, DataTables, SweetAlert2, dan Chart.js dimuat via CDN
 * di layout — file ini hanya berisi perekat antar library tersebut.
 */

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

window.formatRupiah = (value) => rupiahFormatter.format(value ?? 0);

/* ---------- Input mask ribuan untuk .money-input ---------- */

function maskThousands(digits) {
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

document.addEventListener('input', (e) => {
    if (!e.target.matches('.money-input')) return;
    const raw = e.target.value.replace(/\D/g, '');
    e.target.value = raw ? maskThousands(raw) : '';
});

// Format nilai awal yang dirender server.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.money-input').forEach((el) => {
        const raw = el.value.replace(/\D/g, '');
        el.value = raw ? maskThousands(raw) : '';
    });
});

// Sebelum submit, kembalikan ke angka polos agar valid di server.
document.addEventListener(
    'submit',
    (e) => {
        e.target.querySelectorAll?.('.money-input').forEach((el) => {
            el.value = el.value.replace(/\./g, '');
        });
    },
    true
);

/* ---------- Konfirmasi hapus / aksi berbahaya via SweetAlert2 ---------- */

document.addEventListener(
    'submit',
    (e) => {
        const form = e.target;
        if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
        e.preventDefault();
        e.stopPropagation();
        Swal.fire({
            title: 'Anda yakin?',
            text: form.dataset.confirm || 'Tindakan ini tidak dapat dibatalkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = '1';
                form.requestSubmit();
            }
        });
    },
    true
);

/* ---------- Notifikasi flash ---------- */

window.flashSuccess = (message) =>
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: message,
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true,
    });

window.flashError = (message) =>
    Swal.fire({
        icon: 'error',
        title: 'Terjadi Kesalahan',
        text: message,
        confirmButtonColor: '#0d9488',
    });

/* ---------- DataTables default bahasa Indonesia ---------- */

window.dataTableLangId = {
    lengthMenu: 'Tampilkan _MENU_ data',
    zeroRecords: 'Tidak ada data yang cocok',
    info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data',
    infoFiltered: '(disaring dari _MAX_ total data)',
    search: 'Cari:',
    emptyTable: 'Belum ada data',
    paginate: { first: '«', last: '»', next: '›', previous: '‹' },
};

window.initDataTable = (selector, options = {}) =>
    $(selector).DataTable({
        language: window.dataTableLangId,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [],
        ...options,
    });

/* ---------- Toggle lihat kata sandi (ikon mata) ---------- */

const ICON_EYE =
    '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">'
    + '<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z"/>'
    + '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>';

const ICON_EYE_OFF =
    '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">'
    + '<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        // Bungkus input agar tombol mata bisa menempel di sisi kanan.
        const wrapper = document.createElement('div');
        wrapper.className = 'relative';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);
        input.classList.add('pr-10');

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.tabIndex = -1;
        btn.className = 'absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 transition hover:text-slate-600';
        btn.setAttribute('aria-label', 'Tampilkan kata sandi');
        btn.innerHTML = ICON_EYE;

        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? ICON_EYE_OFF : ICON_EYE;
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        wrapper.appendChild(btn);
    });
});

/* ---------- Navigasi bulan: lompat langsung via dropdown ---------- */

document.addEventListener('change', (e) => {
    const nav = e.target.closest('.month-nav');
    if (!nav || !e.target.matches('.mn-month, .mn-year')) return;

    const month = nav.querySelector('.mn-month').value;
    const year = nav.querySelector('.mn-year').value;
    window.location = nav.dataset.urlTemplate.replace('__Y__', year).replace('__M__', month);
});

/* ---------- Select2: dropdown dengan kotak pencarian ---------- */

window.initSearchableSelects = (root = document) => {
    if (!window.jQuery || !window.jQuery.fn.select2) return;

    window.jQuery(root)
        .find('select.searchable-select')
        .each(function () {
            const $el = window.jQuery(this);
            if ($el.hasClass('select2-hidden-accessible')) return; // sudah terpasang

            $el.select2({
                width: '100%',
                placeholder: $el.find('option[value=""]').text().trim() || '— pilih —',
                language: {
                    noResults: () => 'Tidak ditemukan',
                    searching: () => 'Mencari…',
                },
            });

            // Teruskan pilihan Select2 ke event 'change' native agar listener
            // vanilla (mis. toggle Recurring Cost) tetap berjalan.
            $el.on('select2:select select2:clear', function () {
                this.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
};

document.addEventListener('DOMContentLoaded', () => window.initSearchableSelects());

/* ---------- Default Chart.js ---------- */

if (window.Chart) {
    Chart.defaults.font.family =
        "'Instrument Sans', ui-sans-serif, system-ui, -apple-system, sans-serif";
    Chart.defaults.plugins.tooltip.callbacks.label = function (ctx) {
        const v = ctx.parsed.y ?? ctx.parsed;
        return `${ctx.dataset.label ?? ctx.label ?? ''}: ${window.formatRupiah(v)}`.trim();
    };
}
