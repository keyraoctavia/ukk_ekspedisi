import Alpine from 'alpinejs';

document.addEventListener('alpine:init', () => {
    // Dropdown (menu pengguna)
    Alpine.data('dropdown', () => ({
        buka: false,
        toggle() { this.buka = !this.buka; },
        tutup() { this.buka = false; },
    }));

    // Sidebar mobile/tablet
    Alpine.data('sidebar', () => ({ terbuka: false }));

    // Notifikasi (flash message)
    Alpine.data('notifikasi', (detik = 5) => ({
        tampil: true,
        init() { setTimeout(() => (this.tampil = false), detik * 1000); },
    }));
});