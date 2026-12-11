document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('smsSidebar');
    const backdrop = document.getElementById('smsBackdrop');
    const toggleBtn = document.getElementById('sidebarToggle');

    if (toggleBtn && sidebar && backdrop) {
        const closeSidebar = () => {
            sidebar.classList.remove('open');
            backdrop.classList.remove('show');
        };
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            backdrop.classList.toggle('show');
        });
        backdrop.addEventListener('click', closeSidebar);
    }

    // Dynamic Class -> Section filtering if data-section-map exists
    const classSelect = document.querySelector('[data-class-select]');
    const sectionSelect = document.querySelector('[data-section-select]');
    if (classSelect && sectionSelect && window.SMS_SECTIONS) {
        const currentVal = sectionSelect.getAttribute('data-selected') || sectionSelect.value;
        const populateSections = (classId, selectedId = '') => {
            sectionSelect.innerHTML = '<option value="">-- Select Section --</option>';
            const filtered = window.SMS_SECTIONS.filter(s => String(s.class_id) === String(classId));
            filtered.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.section_name + (s.room_number ? ` (Room ${s.room_number})` : '');
                if (String(s.id) === String(selectedId)) opt.selected = true;
                sectionSelect.appendChild(opt);
            });
        };
        if (classSelect.value) {
            populateSections(classSelect.value, currentVal);
        }
        classSelect.addEventListener('change', () => populateSections(classSelect.value, ''));
    }

    // Quick bulk attendance buttons
    document.querySelectorAll('[data-mark-all]').forEach(btn => {
        btn.addEventListener('click', () => {
            const status = btn.getAttribute('data-mark-all');
            document.querySelectorAll(`input[type="radio"][value="${status}"]`).forEach(r => {
                r.checked = true;
            });
        });
    });
});
