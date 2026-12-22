document.addEventListener('DOMContentLoaded', () => {
    const toggleButton = document.querySelector('[data-nav-toggle]');
    const navMenu = document.querySelector('[data-nav-menu]');

    if (toggleButton && navMenu) {
        toggleButton.addEventListener('click', () => {
            const isOpen = navMenu.classList.toggle('is-open');
            toggleButton.setAttribute('aria-expanded', String(isOpen));
        });

        navMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('is-open');
                toggleButton.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Klik baris tabel RW untuk memuat list RT di section kanan
    document.querySelectorAll('tr[data-row-href]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('a, button, form, input, select, label')) {
                return;
            }
            const href = row.getAttribute('data-row-href');
            if (href) {
                window.location.href = href;
            }
        });
    });

    // Pembuka modal native <dialog>
    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modalId = btn.getAttribute('data-open-modal');
            const dialog = modalId ? document.getElementById(modalId) : null;
            if (!dialog || typeof dialog.showModal !== 'function') {
                return;
            }

            // Isi otomatis field form dari atribut data-* jika tersedia (untuk Edit RW / RT)
            if (btn.hasAttribute('data-edit-id')) {
                const form = dialog.querySelector('form');
                if (form) {
                    const setVal = (name, val) => {
                        const el = form.querySelector(`[name="${name}"]`);
                        if (!el) return;
                        if (el.type === 'checkbox') {
                            el.checked = val === '1' || val === 'true';
                        } else {
                            el.value = val ?? '';
                        }
                    };
                    setVal('id', btn.getAttribute('data-edit-id'));
                    setVal('rw_id', btn.getAttribute('data-edit-rw-id'));
                    setVal('nomor_rw', btn.getAttribute('data-edit-nomor-rw'));
                    setVal('nomor_rt', btn.getAttribute('data-edit-nomor-rt'));
                    setVal('nama_kampung', btn.getAttribute('data-edit-kampung'));
                    setVal('nama_ketua', btn.getAttribute('data-edit-ketua'));
                    setVal('no_hp_ketua', btn.getAttribute('data-edit-hp'));
                    setVal('catatan_umum', btn.getAttribute('data-edit-catatan'));
                    setVal('memiliki_bank_sampah', btn.getAttribute('data-edit-bank'));
                }
                const titleEl = dialog.querySelector('[data-modal-title]');
                const customTitle = btn.getAttribute('data-modal-title');
                if (titleEl && customTitle) {
                    titleEl.textContent = customTitle;
                }
            }

            dialog.showModal();
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialog = btn.closest('dialog');
            if (dialog && typeof dialog.close === 'function') {
                dialog.close();
            }
        });
    });

    // Tutup modal saat klik area backdrop
    document.querySelectorAll('dialog.app-modal').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
});
