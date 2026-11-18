<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LabKeep - Inventario de Laboratorio ITMA II</title>

    <!-- Tailwind CSS (Local Offline) + Shell Modular -->
    <script src="/vendor/tailwindcss.js"></script>
    <script src="/js/components/shell.js"></script>

    <!-- Librerías Locales Offline -->
    <script src="/vendor/lucide.min.js"></script>
    <script src="/vendor/exceljs.min.js" defer></script>
    <script src="/vendor/html5-qrcode.min.js" defer></script>
    <script src="/vendor/qrcode.min.js" defer></script>
    <script src="/vendor/html2pdf.bundle.min.js" defer></script>
    <script src="/vendor/xlsx.full.min.js" defer></script>

    <!-- Fuentes y Sistema de Diseño Técnico Limpio -->
    <link rel="stylesheet" href="/fonts/fonts.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="h-screen flex overflow-hidden relative">

    <div id="mobile-sidebar-backdrop" onclick="closeMobileSidebar()" aria-hidden="true"></div>

    @include('partials.sidebar')

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden relative z-10">
        @include('partials.header')

        <main id="main-content" class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 relative">
            @yield('content')
        </main>
    </div>

    <!-- Barra de navegación inferior móvil -->
    <nav class="mobile-bottom-nav md:hidden no-print" id="mobile-bottom-nav">
        <a href="#/" class="mobile-bottom-nav-item" id="mob-nav-home" onclick="closeMobileSidebar()">
            <i data-lucide="layout-dashboard"></i>
            <span>Inicio</span>
        </a>
        <a href="#/substances" class="mobile-bottom-nav-item" id="mob-nav-inventory" onclick="closeMobileSidebar()">
            <i data-lucide="boxes"></i>
            <span>Inventario</span>
        </a>
        <a href="#/scan-qr" class="mobile-bottom-nav-item" id="mob-nav-scan" onclick="closeMobileSidebar()">
            <i data-lucide="qr-code"></i>
            <span>Escanear</span>
        </a>
        <a href="#/notifications" class="mobile-bottom-nav-item" id="mob-nav-notifications" onclick="closeMobileSidebar()">
            <div class="relative flex items-center justify-center">
                <i data-lucide="bell"></i>
                <span id="mob-nav-notif-badge" class="hidden absolute -top-1 -right-2 bg-rose-500 text-white text-3xs font-black px-1 py-0.2 rounded-full ring-1 ring-slate-900">0</span>
            </div>
            <span>Avisos</span>
        </a>
        <button type="button" class="mobile-bottom-nav-item" id="mob-nav-menu" onclick="openMobileSidebar()">
            <i data-lucide="menu"></i>
            <span>Menú</span>
        </button>
    </nav>

    @include('partials.modals')

    <!-- Módulos JS de la aplicación SPA -->
    <script src="/js/state.js"></script>
    <script src="/js/utils.js"></script>
    <script src="/js/components/camera.js"></script>
    <script src="/js/components/qr-scanner.js"></script>
    <script src="/js/components/export.js"></script>
    <script src="/js/components/auth.js"></script>
    <script src="/js/components/modal.js"></script>
    <script src="/js/components/mobile-qr.js"></script>
    <script src="/js/views/dashboard.js"></script>
    <script src="/js/views/substances.js"></script>
    <script src="/js/views/cabinet.js"></script>
    <script src="/js/views/chem-materials.js"></script>
    <script src="/js/views/didactic-materials.js"></script>
    <script src="/js/views/equipos.js"></script>
    <script src="/js/views/detail.js"></script>
    <script src="/js/views/history.js"></script>
    <script src="/js/views/scan-qr.js"></script>
    <script src="/js/views/inventory-check.js"></script>
    <script src="/js/views/backup.js"></script>
    <script src="/js/views/users.js"></script>
    <script src="/js/views/account.js"></script>
    <script src="/js/views/notifications.js"></script>
    <script src="/js/views/loans.js"></script>
    <script src="/js/views/settings.js"></script>
    <script src="/js/consulta/data/ghs.js"></script>
    <script src="/js/consulta/data/nfpa.js"></script>
    <script src="/js/consulta/data/lab-materials.js"></script>
    <script src="/js/consulta/data/ppe.js"></script>
    <script src="/js/consulta/data/compatibility.js"></script>
    <script src="/js/consulta/data/first-aid.js"></script>
    <script src="/js/consulta/data/safety-signs.js"></script>
    <script src="/js/consulta/data/glossary.js"></script>
    <script src="/js/consulta/sections.js"></script>
    <script src="/js/consulta/main.js"></script>
    <script src="/js/views/sga-labels.js"></script>
    <script src="/js/main.js"></script>
</body>
</html>
