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

    // Searchable State Dropdown + Auto GST State Code
    document.querySelectorAll('.if-state-select').forEach(selectEl => {
        const codeSelector = selectEl.getAttribute('data-code-target');
        const codeInput = codeSelector ? document.querySelector(codeSelector) : null;

        const syncCode = () => {
            if (!codeInput) return;
            const opt = selectEl.options[selectEl.selectedIndex];
            const code = opt ? opt.getAttribute('data-code') : '';
            if (code) {
                codeInput.value = code;
            }
        };

        selectEl.addEventListener('change', syncCode);

        if (window.TomSelect) {
            new TomSelect(selectEl, {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
                placeholder: 'Search state...',
                onChange: () => syncCode()
            });
        }
    });
});
