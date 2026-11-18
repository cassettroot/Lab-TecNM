/**
 * LabKeep UI Shell Controller
 * Centraliza paleta Tailwind por espacio, actualización del badge activo, sidebar
 * móvil/colapsable, modo rendimiento ECO, tema Claro/Oscuro y menú de notificaciones.
 */
(function () {
    'use strict';

    const SPACE_THEMES = {
        inventario: {
            50: '#f0fdfa',
            100: '#ccfbf1',
            200: '#99f6e4',
            500: '#14b8a6',
            600: '#0d9488',
            700: '#0f766e',
            800: '#115e59',
            900: '#134e4a'
        },
        oficina: {
            50: '#fffbeb',
            100: '#fef3c7',
            200: '#fde68a',
            500: '#f59e0b',
            600: '#d97706',
            700: '#b45309',
            800: '#92400e',
            900: '#78350f'
        },
        sistemas: {
            50: '#eff6ff',
            100: '#dbeafe',
            200: '#bfdbfe',
            500: '#3b82f6',
            600: '#2563eb',
            700: '#1d4ed8',
            800: '#1e40af',
            900: '#1e3a8a'
        }
    };

    const SPACE_META = {
        inventario: {
            badge: '🧪 Laboratorio de Química',
            subtitle: 'Química',
            icon: 'flask-conical',
            iconBoxBg: 'bg-teal-600',
            subtitleColor: 'text-teal-400'
        },
        oficina: {
            badge: '💼 Inventario de Oficina',
            subtitle: 'Oficina',
            icon: 'briefcase',
            iconBoxBg: 'bg-amber-600',
            subtitleColor: 'text-amber-400'
        },
        sistemas: {
            badge: '💻 Laboratorio de Sistemas',
            subtitle: 'Sistemas',
            icon: 'server',
            iconBoxBg: 'bg-blue-600',
            subtitleColor: 'text-blue-400'
        }
    };

    function applySpaceClass() {
        const savedInv = localStorage.getItem('inventory_id') || 'inventario';
        const validInv = SPACE_META[savedInv] ? savedInv : 'inventario';
        const spaceClasses = ['space-inventario', 'space-oficina', 'space-sistemas'];
        document.documentElement.classList.remove(...spaceClasses);
        document.documentElement.classList.add('space-' + validInv);
        if (document.body) {
            document.body.classList.remove(...spaceClasses);
            document.body.classList.add('space-' + validInv);
        }
        return validInv;
    }

    function applyTailwindBrandTheme() {
        applySpaceClass();
        if (typeof tailwind === 'undefined') return;
        const savedInv = localStorage.getItem('inventory_id') || 'inventario';
        const activeTheme = SPACE_THEMES[savedInv] || SPACE_THEMES.inventario;
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: activeTheme
                    },
                    fontSize: {
                        '2xs': ['0.7rem', { lineHeight: '1rem' }],
                        '3xs': ['0.65rem', { lineHeight: '0.95rem' }]
                    }
                }
            }
        };
    }

    function updateSpaceBadge() {
        const validInv = applySpaceClass();
        const meta = SPACE_META[validInv] || SPACE_META.inventario;

        const labelEl = document.getElementById('active-space-label');
        const badgeEl = document.getElementById('active-space-badge');
        if (labelEl) {
            labelEl.textContent = meta.badge;
        } else if (badgeEl) {
            badgeEl.textContent = meta.badge;
        }

        const brandBox = document.getElementById('sidebar-brand-icon-box');
        if (brandBox) {
            brandBox.className = `${meta.iconBoxBg} text-white p-2 rounded-lg shrink-0 transition-colors`;
            brandBox.innerHTML = `<i data-lucide="${meta.icon}" id="sidebar-brand-icon" class="w-5 h-5"></i>`;
        }

        const brandSubtitle = document.getElementById('sidebar-brand-subtitle');
        if (brandSubtitle) {
            brandSubtitle.textContent = meta.subtitle;
            brandSubtitle.className = `text-3xs ${meta.subtitleColor} font-extrabold tracking-widest uppercase mt-0.5 block`;
        }

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function openMobileSidebar() {
        if (document.body) {
            document.body.classList.add('mobile-sidebar-open');
        }
    }

    function closeMobileSidebar() {
        if (document.body) {
            document.body.classList.remove('mobile-sidebar-open');
        }
    }

    function syncSidebarToggleIcon() {
        const icon = document.getElementById('sidebar-toggle-icon');
        if (!icon) return;
        if (window.innerWidth <= 768) {
            icon.setAttribute('data-lucide', 'menu');
        } else {
            const isCollapsed = document.body && document.body.classList.contains('sidebar-collapsed');
            icon.setAttribute('data-lucide', isCollapsed ? 'panel-left-open' : 'panel-left-close');
        }
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function toggleSidebarCollapse() {
        if (!document.body) return;
        const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebar_collapsed', isCollapsed ? 'true' : 'false');
        syncSidebarToggleIcon();
    }

    function handleSidebarToggle() {
        if (window.innerWidth <= 768) {
            if (document.body && document.body.classList.contains('mobile-sidebar-open')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        } else {
            toggleSidebarCollapse();
        }
    }

    function updateThemeToggleUI(themeName) {
        const sun = document.getElementById('theme-icon-sun');
        const moon = document.getElementById('theme-icon-moon');
        if (!sun || !moon) return;
        if (themeName === 'light') {
            sun.classList.remove('hidden');
            moon.classList.add('hidden');
        } else {
            sun.classList.add('hidden');
            moon.classList.remove('hidden');
        }
    }

    function setWebTheme(themeName) {
        const validTheme = themeName === 'light' ? 'light' : 'dark';
        localStorage.setItem('app_theme', validTheme);
        if (document.body) {
            document.body.classList.remove('theme-light', 'theme-dark');
            document.body.classList.add('theme-' + validTheme);
        }
        updateThemeToggleUI(validTheme);
    }

    function toggleWebTheme() {
        const current = localStorage.getItem('app_theme') || 'dark';
        const next = current === 'light' ? 'dark' : 'light';
        setWebTheme(next);
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function initWebTheme() {
        const savedTheme = localStorage.getItem('app_theme') || 'dark';
        setWebTheme(savedTheme === 'light' ? 'light' : 'dark');
    }

    function toggleNotificationsDropdown() {
        const dd = document.getElementById('header-notifications-dropdown');
        if (!dd) return;
        const isHidden = dd.classList.contains('hidden');
        if (isHidden) {
            dd.classList.remove('hidden');
            if (typeof window.populateNotificationsDropdown === 'function') {
                window.populateNotificationsDropdown();
            }
        } else {
            dd.classList.add('hidden');
        }
    }

    function closeNotificationsDropdown() {
        const dd = document.getElementById('header-notifications-dropdown');
        if (dd) {
            dd.classList.add('hidden');
        }
    }

    function changeInventory(val) {
        if (typeof window.selectSpace === 'function') {
            window.selectSpace(val);
            return;
        }
        localStorage.setItem('inventory_id', val);
        localStorage.setItem('inventory_selected', 'true');
        window.location.reload();
    }

    window.updateSpaceBadge = updateSpaceBadge;
    window.openMobileSidebar = openMobileSidebar;
    window.closeMobileSidebar = closeMobileSidebar;
    window.toggleSidebarCollapse = toggleSidebarCollapse;
    window.handleSidebarToggle = handleSidebarToggle;
    window.syncSidebarToggleIcon = syncSidebarToggleIcon;
    window.updateThemeToggleUI = updateThemeToggleUI;
    window.setWebTheme = setWebTheme;
    window.toggleWebTheme = toggleWebTheme;
    window.initWebTheme = initWebTheme;
    window.toggleNotificationsDropdown = toggleNotificationsDropdown;
    window.closeNotificationsDropdown = closeNotificationsDropdown;
    window.changeInventory = changeInventory;

    if (typeof window.selectSpace !== 'function') {
        window.selectSpace = changeInventory;
    }

    applyTailwindBrandTheme();

    window.addEventListener('resize', syncSidebarToggleIcon);
    document.addEventListener('click', function (e) {
        const container = document.getElementById('header-notifications-container');
        if (container && !container.contains(e.target)) {
            closeNotificationsDropdown();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (document.body && window.innerWidth > 768 && localStorage.getItem('sidebar_collapsed') === 'true') {
            document.body.classList.add('sidebar-collapsed');
        }
        updateSpaceBadge();
        syncSidebarToggleIcon();
        initWebTheme();
    });
})();
