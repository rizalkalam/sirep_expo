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
