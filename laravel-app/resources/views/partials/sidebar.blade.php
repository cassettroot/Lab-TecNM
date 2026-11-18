    <!-- SIDEBAR TÉCNICO -->
    <aside class="glass-sidebar text-slate-300 flex flex-col shrink-0 no-print z-20" id="main-sidebar">
        <div class="sidebar-brand-header p-4 flex items-center justify-between border-b border-white/10">
            <div class="flex items-center gap-3">
                <div class="bg-teal-600 text-white p-2 rounded-lg shrink-0">
                    <i data-lucide="flask-conical" class="w-5 h-5"></i>
                </div>
                <div class="sidebar-brand-text">
                    <h1 class="text-base font-black tracking-tight leading-none text-white">ITMA II</h1>
                    <span class="text-3xs text-teal-400 font-extrabold tracking-widest uppercase mt-0.5 block">Laboratorio</span>
                </div>
            </div>
            <button type="button" id="mobile-close-sidebar-btn" onclick="closeMobileSidebar()" class="p-2 glass-btn rounded-lg text-slate-400 hover:text-white transition md:hidden cursor-pointer shrink-0" title="Cerrar menú">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <nav class="flex-1 p-3 space-y-1.5 overflow-y-auto no-scrollbar" id="sidebar-nav">
            <a href="#/" id="nav-dashboard" class="nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-semibold" data-tooltip="Panel de Control">
                <i data-lucide="layout-dashboard" class="w-4 h-4 text-teal-400"></i>
                <span class="sidebar-text text-xs sm:text-sm">Panel de Control</span>
            </a>

            <!-- Grupo 1: Inventario & Almacén -->
            <div class="nav-group expanded" id="group-inventory">
                <button type="button" onclick="toggleSidebarGroup('group-inventory')" class="nav-group-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-lg text-xs sm:text-sm" data-tooltip="Inventario & Almacén">
                    <div class="flex items-center gap-3">
                        <i data-lucide="boxes" class="w-4 h-4 text-sky-400"></i>
                        <span class="sidebar-text">Inventario & Almacén</span>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 nav-chevron"></i>
                </button>
                <div class="nav-sub-menu pl-2 py-1 space-y-1">
                    <a href="#/substances" id="nav-substances" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Reactivos y Sustancias">
                        <i data-lucide="beaker" class="w-3.5 h-3.5 text-teal-400"></i>
                        <span class="sidebar-text">Reactivos y Sustancias</span>
                    </a>
                    <a href="#/cabinet" id="nav-cabinet" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Almacén Virtual">
                        <i data-lucide="grid-3x3" class="w-3.5 h-3.5 text-sky-400"></i>
                        <span class="sidebar-text">Almacén Virtual</span>
                    </a>
                    <a href="#/chemical-materials" id="nav-chem-materials" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Materiales Químicos">
                        <i data-lucide="droplet" class="w-3.5 h-3.5 text-teal-300"></i>
                        <span class="sidebar-text">Materiales Químicos</span>
                    </a>
                    <a href="#/didactic-materials" id="nav-did-materials" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Materiales Didácticos">
                        <i data-lucide="graduation-cap" class="w-3.5 h-3.5 text-sky-400"></i>
                        <span class="sidebar-text">Materiales Didácticos</span>
                    </a>
                    <a href="#/equipos" id="nav-equipos" class="nav-item hidden flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Bienes y Equipos">
                        <i data-lucide="monitor" class="w-3.5 h-3.5 text-sky-400"></i>
                        <span class="sidebar-text">Bienes y Equipos</span>
                    </a>
                    <a href="#/inventory-check" id="nav-inventory-check" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Chequeo de Inventario">
                        <i data-lucide="clipboard-check" class="w-3.5 h-3.5 text-emerald-400"></i>
                        <span class="sidebar-text">Chequeo de Inventario</span>
                    </a>
                </div>
            </div>

            <!-- Grupo 2: Operaciones & Control -->
            <div class="nav-group" id="group-operations">
                <button type="button" onclick="toggleSidebarGroup('group-operations')" class="nav-group-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-lg text-xs sm:text-sm" data-tooltip="Operaciones & Control">
                    <div class="flex items-center gap-3">
                        <i data-lucide="scan-line" class="w-4 h-4 text-emerald-400"></i>
                        <span class="sidebar-text">Operaciones & Control</span>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 nav-chevron"></i>
                </button>
                <div class="nav-sub-menu pl-2 py-1 space-y-1">
                    <a href="#/scan-qr" id="nav-scan-qr" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Escanear QR">
                        <i data-lucide="qr-code" class="w-3.5 h-3.5 text-emerald-400"></i>
                        <span class="sidebar-text">Escanear QR</span>
                    </a>
                    <a href="#/loans" id="nav-loans" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold relative" data-tooltip="Préstamos & Devoluciones">
                        <i data-lucide="handshake" class="w-3.5 h-3.5 text-amber-400"></i>
                        <span class="sidebar-text">Préstamos & Devoluciones</span>
                        <span id="loans-badge-dot" class="hidden absolute right-2 top-2.5 w-2 h-2 bg-rose-500 rounded-full animate-ping"></span>
                        <span id="loans-badge-count" class="hidden ml-auto bg-rose-500 text-white text-3xs font-extrabold px-1.5 py-0.5 rounded-full">0</span>
                    </a>
                    <a href="#/history" id="nav-history" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Historial de Cambios">
                        <i data-lucide="history" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span class="sidebar-text">Historial de Cambios</span>
                    </a>
                    <a href="#/consulta" id="nav-consulta" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Centro de Consulta">
                        <i data-lucide="book-open-check" class="w-3.5 h-3.5 text-teal-300"></i>
                        <span class="sidebar-text">Centro de Consulta</span>
                    </a>
                    <a href="#/sga-labels" id="nav-sga-labels" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Generador Etiquetas SGA">
                        <i data-lucide="tag" class="w-3.5 h-3.5 text-amber-400"></i>
                        <span class="sidebar-text">Etiquetas SGA</span>
                    </a>
                </div>
            </div>

            <!-- Grupo 3: Sistema & Ajustes -->
            <div class="nav-group" id="group-system">
                <button type="button" onclick="toggleSidebarGroup('group-system')" class="nav-group-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-lg text-xs sm:text-sm" data-tooltip="Sistema & Ajustes">
                    <div class="flex items-center gap-3">
                        <i data-lucide="sliders-horizontal" class="w-4 h-4 text-sky-400"></i>
                        <span class="sidebar-text">Sistema & Ajustes</span>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 nav-chevron"></i>
                </button>
                <div class="nav-sub-menu pl-2 py-1 space-y-1">
                    <a href="#/notifications" id="nav-notifications" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold relative" data-tooltip="Notificaciones y Aprobaciones">
                        <i data-lucide="bell" class="w-3.5 h-3.5 text-amber-400"></i>
                        <span class="sidebar-text">Notificaciones y Aprobaciones</span>
                        <span id="nav-notification-badge" class="hidden ml-auto bg-amber-500 text-slate-950 text-3xs font-black px-1.5 py-0.5 rounded-full">0</span>
                    </a>
                    <a href="#/settings" id="nav-settings" class="nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold" data-tooltip="Configuración">
                        <i data-lucide="settings" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span class="sidebar-text">Configuración</span>
                    </a>
                </div>
            </div>

            <!-- Acceso Rápido: Conectar Celular (Código QR) -->
            <div class="px-1.5 pt-3 mt-2 border-t border-white/10">
                <button type="button" onclick="openMobileWebQrModal()" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-bold text-sky-300 bg-sky-500/10 hover:bg-sky-500/20 border border-sky-500/25 transition cursor-pointer" data-tooltip="Abrir en Teléfono (QR)">
                    <i data-lucide="qr-code" class="w-4 h-4 text-sky-400 shrink-0"></i>
                    <span class="sidebar-text truncate">Conectar Celular (QR)</span>
                </button>
            </div>
        </nav>

        <div class="p-4 border-t border-white/10 text-center text-3xs text-slate-400 font-medium sidebar-footer-text">
            <span>LabKeep Laravel • ITMA II &copy; 2026</span>
        </div>
    </aside>
