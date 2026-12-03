/**
 * Interaksi UI sederhana (tanpa library): sidebar mobile, dropdown, toast,
 * modal konfirmasi, preview upload gambar, dan isi lokasi otomatis dari fasilitas.
 */
document.addEventListener('DOMContentLoaded', () => {
    // ---------- Sidebar mobile ----------
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const toggleSidebar = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
    };
    document.getElementById('sidebar-open')?.addEventListener('click', () => toggleSidebar(true));
    document.getElementById('sidebar-close')?.addEventListener('click', () => toggleSidebar(false));
    backdrop?.addEventListener('click', () => toggleSidebar(false));

    // ---------- Dropdown ----------
    document.querySelectorAll('[data-dropdown]').forEach((dd) => {
        const menu = dd.querySelector('[data-dropdown-menu]');
        dd.querySelector('[data-dropdown-toggle]')?.addEventListener('click', (e) => {
            e.stopPropagation();
            menu.classList.toggle('hidden');
        });
        document.addEventListener('click', () => menu.classList.add('hidden'));
    });

    // ---------- Toast: tutup otomatis setelah 5 detik ----------
    document.querySelectorAll('.toast').forEach((toast) => {
        const close = () => {
            toast.classList.add('opacity-0', 'translate-x-4');
            setTimeout(() => toast.remove(), 300);
        };
        toast.querySelector('.toast-close')?.addEventListener('click', close);
        setTimeout(close, 5000);
    });

    // ---------- Modal konfirmasi untuk form ber-atribut data-confirm ----------
    const modal = document.getElementById('confirm-modal');
    let pendingForm = null;
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            pendingForm = form;
            document.getElementById('confirm-message').textContent = form.dataset.confirm;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    });
    const closeModal = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); pendingForm = null; };
    modal?.querySelectorAll('[data-confirm-cancel]').forEach((el) => el.addEventListener('click', closeModal));
    document.getElementById('confirm-ok')?.addEventListener('click', () => {
        if (pendingForm) { pendingForm.dataset.confirmed = '1'; pendingForm.submit(); }
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) closeModal(); });

    // ---------- Upload foto: drag & drop + preview ----------
    document.querySelectorAll('[data-upload]').forEach((zone) => {
        const input = zone.querySelector('input[type=file]');
        const preview = zone.querySelector('[data-upload-preview]');
        const placeholder = zone.querySelector('[data-upload-placeholder]');
        const fileName = zone.querySelector('[data-upload-name]');
        const errorBox = zone.parentElement.querySelector('[data-upload-error]');
        const maxSize = parseInt(zone.dataset.maxSize || '2097152', 10);
        const allowed = ['image/jpeg', 'image/png'];

        const show = (file) => {
            if (errorBox) errorBox.textContent = '';
            if (!allowed.includes(file.type)) {
                if (errorBox) errorBox.textContent = zone.dataset.msgType;
                input.value = '';
                return;
            }
            if (file.size > maxSize) {
                if (errorBox) errorBox.textContent = zone.dataset.msgSize;
                input.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (ev) => {
                preview.src = ev.target.result;
                preview.classList.remove('hidden');
                placeholder?.classList.add('hidden');
                if (fileName) fileName.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            };
            reader.readAsDataURL(file);
        };

        input.addEventListener('change', () => input.files[0] && show(input.files[0]));
        ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => {
            e.preventDefault(); zone.classList.add('border-brand-500', 'bg-brand-50');
        }));
        ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, (e) => {
            e.preventDefault(); zone.classList.remove('border-brand-500', 'bg-brand-50');
        }));
        zone.addEventListener('drop', (e) => {
            if (e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                show(e.dataTransfer.files[0]);
            }
        });
    });

    // ---------- Form laporan: filter fasilitas sesuai gedung & isi lokasi otomatis ----------
    const buildingSel = document.getElementById('building_id');
    const facilitySel = document.getElementById('facility_id');
    const floorInput = document.getElementById('floor');
    const roomInput = document.getElementById('room');
    const categorySel = document.getElementById('category_id');
    if (buildingSel && facilitySel) {
        const filterFacilities = () => {
            const b = buildingSel.value;
            facilitySel.querySelectorAll('option[data-building]').forEach((opt) => {
                const show = !b || opt.dataset.building === b;
                opt.hidden = !show;
                opt.disabled = !show;
            });
            const selected = facilitySel.selectedOptions[0];
            if (selected && selected.disabled) facilitySel.value = '';
            if (floorInput && buildingSel.selectedOptions[0]) {
                const max = buildingSel.selectedOptions[0].dataset.floors;
                if (max) floorInput.max = max;
            }
        };
        buildingSel.addEventListener('change', filterFacilities);
        facilitySel.addEventListener('change', () => {
            const opt = facilitySel.selectedOptions[0];
            if (!opt || !opt.dataset.building) return;
            buildingSel.value = opt.dataset.building;
            if (floorInput) floorInput.value = opt.dataset.floor;
            if (roomInput) roomInput.value = opt.dataset.room;
            if (categorySel && opt.dataset.category) categorySel.value = opt.dataset.category;
            filterFacilities();
        });
        filterFacilities();
    }

    // ---------- Rating bintang interaktif ----------
    document.querySelectorAll('[data-rating]').forEach((wrap) => {
        const inputs = wrap.querySelectorAll('input[type=radio]');
        const labels = wrap.querySelectorAll('label');
        const paint = (n) => labels.forEach((l, i) => {
            l.classList.toggle('text-amber-400', i < n);
            l.classList.toggle('text-slate-300', i >= n);
        });
        labels.forEach((l, i) => {
            l.addEventListener('mouseenter', () => paint(i + 1));
            l.addEventListener('click', () => { inputs[i].checked = true; paint(i + 1); });
        });
        wrap.addEventListener('mouseleave', () => {
            const checked = [...inputs].findIndex((r) => r.checked);
            paint(checked + 1);
        });
    });

    // ---------- Scroll komentar ke bawah ----------
    const thread = document.getElementById('comment-thread');
    if (thread) thread.scrollTop = thread.scrollHeight;
});
