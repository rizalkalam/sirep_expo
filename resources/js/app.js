import '@hotwired/turbo';

// Listener dipasang di document supaya tetap berlaku setelah Turbo mengganti isi halaman.
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-salin]');

    if (!button) {
        return;
    }

    await copy(button.dataset.salin);

    const label = button.dataset.label ?? button.textContent;
    button.dataset.label = label;
    button.textContent = 'Tersalin';
    setTimeout(() => (button.textContent = label), 1500);
});

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-cetak]')) {
        window.print();
    }
});

// Foto terlalu besar ditolak sebelum diunggah, supaya tidak menunggu lama lalu gagal.
document.addEventListener('change', (event) => {
    const input = event.target.closest('input[type=file][data-maks]');

    if (!input) {
        return;
    }

    const tooBig = input.files[0]?.size > Number(input.dataset.maks);
    input.setCustomValidity(tooBig ? input.dataset.pesanMaks : '');
    input.reportValidity();
});

// Nama dan ukuran file tampil setelah foto dipilih.
document.addEventListener('change', (event) => {
    const box = event.target.closest('[data-unggah]');

    if (!box) {
        return;
    }

    const file = event.target.files[0];
    box.querySelector('[data-kosong]').hidden = Boolean(file);
    box.querySelector('[data-terisi]').hidden = !file;

    if (file) {
        const size = file.size < 1048576 ? `${Math.ceil(file.size / 1024)} KB` : `${(file.size / 1048576).toFixed(1).replace('.', document.documentElement.lang === 'en' ? '.' : ',')} MB`;
        box.querySelector('[data-nama]').textContent = file.name;
        box.querySelector('[data-ukuran]').textContent = size;
    }
});

// Mengganti bahasa memuat ulang halaman, jadi isian yang belum dikirim hilang.
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-bahasa]');

    if (!link) {
        return;
    }

    const nav = link.closest('nav');
    const unsent = 'belumTerkirim' in nav.dataset || [...document.querySelectorAll('main form')].some((form) => [...form.elements].some(isFilled));

    if (unsent && !window.confirm(nav.dataset.peringatan)) {
        event.preventDefault();
    }
});

/** Isian berbeda dari saat halaman dimuat. */
function isFilled(field) {
    if (field.type === 'file') {
        return field.files.length > 0;
    }

    if (field.type === 'checkbox' || field.type === 'radio') {
        return field.checked !== field.defaultChecked;
    }

    return 'defaultValue' in field && field.value !== field.defaultValue;
}

// Pratinjau nominal disetujui. Nilai yang disimpan tetap dihitung server.
document.addEventListener('input', (event) => {
    const form = event.target.closest('form[data-hitung]');

    if (!form || event.target.name !== 'biaya_tidak_diganti') {
        return;
    }

    const cost = Math.max(Number(event.target.value) || 0, 0);
    const approved = Math.min(Math.max(Number(form.dataset.nota) - cost, 0), Number(form.dataset.plafon));
    const rupiah = (amount) => 'Rp' + String(amount).replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    form.querySelector('[data-biaya]').textContent = '−' + rupiah(cost);
    form.querySelectorAll('[data-hasil]').forEach((node) => (node.textContent = rupiah(approved)));
});

async function copy(text) {
    // Clipboard API hanya tersedia di HTTPS dan localhost.
    if (navigator.clipboard) {
        return navigator.clipboard.writeText(text);
    }

    const input = document.createElement('textarea');
    input.value = text;
    document.body.append(input);
    input.select();
    document.execCommand('copy');
    input.remove();
}
