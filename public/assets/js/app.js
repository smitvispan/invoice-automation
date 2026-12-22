document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        lucide.createIcons();
    }

    // Theme toggle
    const themeBtn = document.getElementById('themeToggleBtn');
    const htmlEl = document.documentElement;
    const savedTheme = localStorage.getItem('if_theme') || 'light';
    htmlEl.setAttribute('data-bs-theme', savedTheme);

    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            const next = htmlEl.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            htmlEl.setAttribute('data-bs-theme', next);
            localStorage.setItem('if_theme', next);
        });
    }

    // Sidebar toggle
    const sidebar = document.getElementById('ifSidebar');
    const sidebarBtn = document.getElementById('sidebarToggleBtn');
    const backdrop = document.getElementById('ifSidebarBackdrop');
    if (sidebar && sidebarBtn) {
        if (localStorage.getItem('if_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
            sidebar.classList.add('collapsed');
        }
        const closeMobile = () => {
            sidebar.classList.remove('mobile-open');
            if (backdrop) backdrop.classList.remove('show');
        };
        sidebarBtn.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                const opening = !sidebar.classList.contains('mobile-open');
                sidebar.classList.toggle('mobile-open', opening);
                if (backdrop) backdrop.classList.toggle('show', opening);
            } else {
                sidebar.classList.toggle('collapsed');
                localStorage.setItem('if_sidebar_collapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
            }
        });
        if (backdrop) {
            backdrop.addEventListener('click', closeMobile);
        }
    }

    // Auto-show Bootstrap toasts
    document.querySelectorAll('.toast').forEach(el => {
        if (window.bootstrap) {
            new bootstrap.Toast(el, { delay: 5000 }).show();
        }
    });

    // Confirmation prompts
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('submit', e => {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // Searchable State Dropdown + Auto GST State Code (works with both TomSelect & native select)
    const stateCodeMap = {
        'Jammu and Kashmir': '01', 'Himachal Pradesh': '02', 'Punjab': '03', 'Chandigarh': '04',
        'Uttarakhand': '05', 'Haryana': '06', 'Delhi': '07', 'Rajasthan': '08',
        'Uttar Pradesh': '09', 'Bihar': '10', 'Sikkim': '11', 'Arunachal Pradesh': '12',
        'Nagaland': '13', 'Manipur': '14', 'Mizoram': '15', 'Tripura': '16',
        'Meghalaya': '17', 'Assam': '18', 'West Bengal': '19', 'Jharkhand': '20',
        'Odisha': '21', 'Chhattisgarh': '22', 'Madhya Pradesh': '23', 'Gujarat': '24',
        'Dadra and Nagar Haveli and Daman and Diu': '26', 'Maharashtra': '27',
        'Andhra Pradesh (Old)': '28', 'Karnataka': '29', 'Goa': '30', 'Lakshadweep': '31',
        'Kerala': '32', 'Tamil Nadu': '33', 'Puducherry': '34',
        'Andaman and Nicobar Islands': '35', 'Telangana': '36', 'Andhra Pradesh': '37',
        'Ladakh': '38', 'Other Territory': '97'
    };

    const syncStateCode = (selectEl, val) => {
        const codeSelector = selectEl.getAttribute('data-code-target');
        const codeInput = codeSelector ? document.querySelector(codeSelector) : null;
        if (!codeInput) return;
        const selectedVal = val !== undefined ? val : selectEl.value;
        codeInput.value = stateCodeMap[selectedVal] || '';
    };

    document.querySelectorAll('.if-state-select').forEach(selectEl => {
        selectEl.addEventListener('change', () => syncStateCode(selectEl));

        if (window.TomSelect) {
            new TomSelect(selectEl, {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
                placeholder: 'Search state...',
                onChange: (value) => syncStateCode(selectEl, value)
            });
        }
    });
});
