        <!-- HEADER SUPERIOR -->
        <header class="h-16 glass-header flex items-center justify-between px-3 sm:px-6 lg:px-8 shrink-0 no-print z-20">
            <div class="flex items-center gap-2 sm:gap-4 min-w-0">
                <button id="sidebar-toggle-btn" onclick="handleSidebarToggle()" class="p-2 glass-btn rounded-lg text-slate-300 hover:text-white transition flex items-center justify-center shrink-0 cursor-pointer" title="Menú lateral">
                    <i data-lucide="panel-left-close" id="sidebar-toggle-icon" class="w-4.5 h-4.5 text-teal-400"></i>
                </button>

                <h2 id="page-title" class="text-base sm:text-xl font-black text-white tracking-tight truncate max-w-[120px] xs:max-w-[170px] sm:max-w-none">Panel de Control</h2>
                <div class="hidden sm:block h-6 w-px bg-white/10"></div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="openSpaceSelectModal()" id="active-space-badge" class="px-2.5 sm:px-3 py-1.5 rounded-lg text-2xs sm:text-xs font-extrabold glass-card text-white border border-white/10 flex items-center gap-1.5 hover:border-teal-400/50 transition cursor-pointer" title="Cambiar espacio activo">
                        🧪 Química
                    </button>
                    <button onclick="openSpaceSelectModal()" class="hidden md:flex items-center gap-1.5 text-xs font-extrabold glass-btn hover:border-teal-400/50 text-white px-3 py-1.5 rounded-lg transition cursor-pointer">
                        <i data-lucide="building" class="w-3.5 h-3.5 text-teal-400"></i>
                        <span class="hidden md:inline">Cambiar Espacio</span>
                    </button>
                </div>
                <select id="inventory-selector" onchange="changeInventory(this.value)" class="hidden">
                    <option value="inventario">Laboratorio de Química</option>
                    <option value="oficina">Inventario de Oficina</option>
                    <option value="sistemas">Laboratorio de Sistemas</option>
                </select>
            </div>

            <!-- Controles a la derecha del Header -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <button type="button" onclick="openMobileWebQrModal()" id="mobile-qr-btn" class="hidden sm:flex glass-btn px-2.5 py-2 rounded-lg text-slate-300 hover:text-white transition items-center gap-1.5 cursor-pointer text-xs font-bold bg-sky-500/10 hover:bg-sky-500/20 border border-sky-500/30" title="Escanear Código QR para abrir en Celular">
                    <i data-lucide="smartphone" class="w-4 h-4 text-sky-400"></i>
                    <span class="hidden md:inline text-3xs font-extrabold tracking-wider text-sky-300 uppercase">Móvil QR</span>
                </button>

                <button type="button" onclick="toggleLowSpecMode()" id="low-spec-toggle-btn" class="hidden sm:flex glass-btn px-2.5 py-2 rounded-lg text-slate-300 hover:text-white transition items-center gap-1.5 cursor-pointer text-xs font-bold" title="Activar/Desactivar Modo Rendimiento">
                    <i data-lucide="zap" id="low-spec-icon" class="w-4 h-4 text-emerald-400"></i>
                    <span id="low-spec-text" class="hidden md:inline text-3xs font-extrabold tracking-wider">ECO</span>
                </button>

                <button type="button" onclick="toggleWebTheme()" id="theme-toggle-btn" class="glass-btn p-2 rounded-lg text-slate-300 hover:text-white transition flex items-center justify-center cursor-pointer" title="Cambiar Tema (Claro / Oscuro)">
                    <i data-lucide="sun" id="theme-icon-sun" class="w-4 h-4 text-amber-300 hidden"></i>
                    <i data-lucide="moon" id="theme-icon-moon" class="w-4 h-4 text-sky-300"></i>
                </button>

                <div class="relative" id="header-notifications-container">
                    <button type="button" onclick="toggleNotificationsDropdown()" id="header-notifications-btn" class="glass-btn p-2 rounded-lg text-slate-300 hover:text-white transition flex items-center justify-center cursor-pointer relative" title="Bandeja de Notificaciones y Aprobaciones">
                        <i data-lucide="bell" id="header-bell-icon" class="w-4 h-4 text-amber-300"></i>
                        <span id="header-notification-badge" class="hidden absolute -top-1 -right-1 bg-rose-500 text-white text-3xs font-black px-1.5 py-0.2 rounded-full ring-2 ring-slate-950">0</span>
                    </button>
                    <div id="header-notifications-dropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 glass-card rounded-xl border border-white/15 shadow-2xl p-4 z-50 animate-fade-in">
                        <div class="flex items-center justify-between pb-3 border-b border-white/10">
                            <div class="flex items-center gap-2">
                                <i data-lucide="bell-ring" class="w-4 h-4 text-amber-400"></i>
                                <span class="text-xs font-black tracking-tight text-white">Notificaciones y Aprobaciones</span>
                            </div>
                            <span id="header-dropdown-badge" class="text-3xs font-black bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded-md">0 pendientes</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-3 border-b border-white/10 text-center" id="header-dropdown-stats">
                            <div class="p-2 rounded-lg bg-cyan-950/30 border border-cyan-500/20">
                                <span class="text-3xs text-cyan-300 block font-bold">🧪 Química</span>
                                <strong id="hdr-stat-chem" class="text-xs font-black text-white">0</strong>
                            </div>
                            <div class="p-2 rounded-lg bg-sky-950/30 border border-sky-500/20">
                                <span class="text-3xs text-sky-300 block font-bold">💻 Sistemas</span>
                                <strong id="hdr-stat-sis" class="text-xs font-black text-white">0</strong>
                            </div>
                            <div class="p-2 rounded-lg bg-emerald-950/30 border border-emerald-500/20">
                                <span class="text-3xs text-emerald-300 block font-bold">🏢 Oficina</span>
                                <strong id="hdr-stat-ofc" class="text-xs font-black text-white">0</strong>
                            </div>
                        </div>
                        <div id="header-dropdown-list" class="py-2 space-y-2 max-h-56 overflow-y-auto no-scrollbar">
                            <div class="py-4 text-center text-slate-400 text-xs font-medium">Sin notificaciones pendientes</div>
                        </div>
                        <div class="pt-3 border-t border-white/10 text-center">
                            <a href="#/notifications" onclick="closeNotificationsDropdown()" class="w-full py-2 px-3 bg-teal-600 hover:bg-teal-500 text-white rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5">
                                <i data-lucide="inbox" class="w-4 h-4"></i>
                                <span>Ver Bandeja Completa de Aprobaciones</span>
                            </a>
                        </div>
                    </div>
                </div>

                <div id="user-auth-control" class="flex items-center gap-2.5"></div>
            </div>
        </header>
