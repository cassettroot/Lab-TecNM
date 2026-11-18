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
            50: '#eff6ff',
            100: '#dbeafe',
            200: '#bfdbfe',
            500: '#3b82f6',
            600: '#2563eb',
            700: '#1d4ed8',
            800: '#1e40af',
            900: '#1e3a8a'
        },
        sistemas: {
            50: '#f0f9ff',
            100: '#e0f2fe',
            200: '#bae6fd',
            500: '#0ea5e9',
            600: '#0284c7',
            700: '#0369a1',
            800: '#075985',
            900: '#0c4a6e'
        }
    };

    const SPACE_BADGES = {
        inventario: '🧪 Química',
        oficina: '💼 Oficina',
        sistemas: '💻 Sistemas'
    };

    function applyTailwindBrandTheme() {
        if (typeof tailwind === 'undefined') return;
        const savedInv = localStorage.getItem('inventory_id') || 'inventario';
        const activeTheme = SPACE_THEMES[savedInv] || SPACE_THEMES.inventario;
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: activeTheme
                    }
                }
            }
        };
    }

    function updateSpaceBadge() {
        const savedInv = localStorage.getItem('inventory_id') || 'inventario';
        const badge = document.getElementById('active-space-badge');
        if (badge) {
            badge.textContent = SPACE_BADGES[savedInv] || SPACE_BADGES.inventario;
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

    function updateLowSpecUI(isActive) {
        const btn = document.getElementById('low-spec-toggle-btn');
        const text = document.getElementById('low-spec-text');
        if (!btn) return;
        if (isActive) {
            btn.classList.add('bg-emerald-500/20', 'border-emerald-500/40', 'text-emerald-300');
            if (text) text.textContent = 'ECO ON';
        } else {
            btn.classList.remove('bg-emerald-500/20', 'border-emerald-500/40', 'text-emerald-300');
            if (text) text.textContent = 'ECO';
        }
    }

    function setLowSpecMode(enable) {
        localStorage.setItem('low_spec_mode', enable ? 'true' : 'false');
        document.documentElement.classList.toggle('low-spec-mode', Boolean(enable));
        if (document.body) {
            document.body.classList.toggle('low-spec-mode', Boolean(enable));
        }
        updateLowSpecUI(Boolean(enable));
    }

    function toggleLowSpecMode() {
        const current = localStorage.getItem('low_spec_mode') === 'true';
        const next = !current;
        setLowSpecMode(next);
        if (typeof window.showToast === 'function') {
            window.showToast(next ? '⚡ Modo Rendimiento Activado' : '✨ Modo Estándar Activado', 'info');
        }
    }

    function initLowSpecDetection() {
        let shouldEnable = false;
        const saved = localStorage.getItem('low_spec_mode');
        if (saved !== null) {
            shouldEnable = saved === 'true';
        } else {
            const cores = navigator.hardwareConcurrency || 4;
            const memory = navigator.deviceMemory || 4;
            const isLinux = /Linux/i.test(navigator.userAgent || '');
            if (cores <= 2 || memory <= 2 || (isLinux && cores <= 4)) {
                shouldEnable = true;
            }
        }
        setLowSpecMode(shouldEnable);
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
    window.updateLowSpecUI = updateLowSpecUI;
    window.setLowSpecMode = setLowSpecMode;
    window.toggleLowSpecMode = toggleLowSpecMode;
    window.initLowSpecDetection = initLowSpecDetection;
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
        initLowSpecDetection();
        initWebTheme();
    });
})();
