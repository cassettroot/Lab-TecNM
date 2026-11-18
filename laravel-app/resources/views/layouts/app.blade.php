<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LabKeep - Inventario de Laboratorio ITMA II</title>

    <!-- Tailwind CSS (Local Offline) + Interfaz Modular -->
    <script src="/vendor/tailwindcss.js"></script>
    <script src="/js/componentes/interfaz.js"></script>

    <!-- Librerías Locales Offline -->
    <script src="/vendor/lucide.min.js"></script>
    <script src="/vendor/exceljs.min.js" defer></script>
    <script src="/vendor/html5-qrcode.min.js" defer></script>
    <script src="/vendor/qrcode.min.js" defer></script>
    <script src="/vendor/html2pdf.bundle.min.js" defer></script>
    <script src="/vendor/xlsx.full.min.js" defer></script>

    <!-- Fuentes y Sistema de Diseño Técnico Limpio -->
    <link rel="stylesheet" href="/fonts/fonts.css">
    <link rel="stylesheet" href="/css/estilos.css">
</head>
<body class="h-screen flex overflow-hidden relative">

    <div id="mobile-sidebar-backdrop" onclick="closeMobileSidebar()" aria-hidden="true"></div>

    @include('parciales.barra-lateral')

    <div class="flex-1 flex flex-col min-w-0 overflow-hidden relative z-10">
        @include('parciales.encabezado')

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

    @include('parciales.modales')

    <!-- Módulos JS de la aplicación SPA organizados por sección -->
    <!-- Núcleo -->
    <script src="/js/nucleo/estado.js"></script>
    <script src="/js/nucleo/utilidades.js"></script>

    <!-- Componentes compartidos -->
    <script src="/js/componentes/camara.js"></script>
    <script src="/js/componentes/escaner-qr.js"></script>
    <script src="/js/componentes/exportar.js"></script>
    <script src="/js/componentes/autenticacion.js"></script>
    <script src="/js/componentes/modales.js"></script>

    <!-- Panel principal -->
    <script src="/js/vistas/panel/panel.js"></script>

    <!-- Inventario y Almacén -->
    <script src="/js/vistas/inventario/sustancias.js"></script>
    <script src="/js/vistas/inventario/almacen.js"></script>
    <script src="/js/vistas/inventario/materiales.js"></script>
    <script src="/js/vistas/inventario/didacticos.js"></script>
    <script src="/js/vistas/inventario/equipos.js"></script>
    <script src="/js/vistas/inventario/detalle.js"></script>
    <script src="/js/vistas/inventario/chequeo-inventario.js"></script>

    <!-- Operaciones y Control -->
    <script src="/js/vistas/operaciones/escanear-qr.js"></script>
    <script src="/js/vistas/operaciones/prestamos.js"></script>
    <script src="/js/vistas/operaciones/historial.js"></script>
    <script src="/js/vistas/operaciones/etiquetas-sga.js"></script>
    <script src="/js/consulta/datos/sga.js"></script>
    <script src="/js/consulta/datos/nfpa.js"></script>
    <script src="/js/consulta/datos/materiales-laboratorio.js"></script>
    <script src="/js/consulta/datos/epp.js"></script>
    <script src="/js/consulta/datos/compatibilidad.js"></script>
    <script src="/js/consulta/datos/primeros-auxilios.js"></script>
    <script src="/js/consulta/datos/senaletica.js"></script>
    <script src="/js/consulta/datos/glosario.js"></script>
    <script src="/js/consulta/secciones.js"></script>
    <script src="/js/consulta/principal.js"></script>

    <!-- Sistema y Ajustes -->
    <script src="/js/vistas/sistema/notificaciones.js"></script>
    <script src="/js/vistas/sistema/configuracion.js"></script>
    <script src="/js/vistas/sistema/usuarios.js"></script>
    <script src="/js/vistas/sistema/cuenta.js"></script>
    <script src="/js/vistas/sistema/respaldos.js"></script>

    <!-- Enrutador e inicialización -->
    <script src="/js/nucleo/principal.js"></script>
</body>
</html>
