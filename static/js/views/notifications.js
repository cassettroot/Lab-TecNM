/**
 * static/js/views/notifications.js
 * ─────────────────────────────────────────────────────────────
 * Centro Unificado de Notificaciones y Aprobaciones Globales
 * Incluye:
 * - Préstamos de los 3 laboratorios (Química, Sistemas, Oficina)
 * - Solicitudes de cambio en reactivos y materiales (Change Requests)
 * - Autorización y control de dispositivos móviles vinculados
 * ─────────────────────────────────────────────────────────────
 */

let _notificationsState = {
    activeTab: 'all_pending', // 'all_pending', 'loans', 'requests', 'devices'
    labFilter: 'all',         // 'all', 'inventario', 'sistemas', 'oficina'
    loansStatusFilter: 'pending', // 'all', 'pending', 'active', 'concluded'
    loans: [],
    requests: [],
    devices: [],
    metrics: {}
};

async function renderNotificationsView(container) {
    if (!state.isLoggedIn) {
        container.innerHTML = `
            <div class="glass-card-premium border border-slate-700/60 rounded-3xl p-12 text-center text-slate-300 max-w-xl mx-auto space-y-4 bg-slate-900/90 text-white">
                <i data-lucide="lock" class="w-12 h-12 text-amber-400 mx-auto mb-2 animate-bounce"></i>
                <h3 class="text-xl font-extrabold text-white">Iniciar Sesión Requerido</h3>
                <p class="text-xs text-slate-300 font-medium">Por favor inicie sesión como Administrador o Responsable para acceder a la bandeja de notificaciones y aprobaciones.</p>
                <button onclick="openAuthModal()" class="px-6 py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold rounded-xl transition text-xs shadow-md cursor-pointer">
                    Iniciar Sesión
                </button>
            </div>
        `;
        if (window.lucide) window.lucide.createIcons();
        return;
    }

    container.innerHTML = `
        <div class="space-y-6 animate-fade-in max-w-6xl mx-auto pb-12">
            <!-- Hero Header -->
            <div class="glass-card rounded-3xl p-4 sm:p-6 border border-white/10 shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3.5 sm:gap-4 w-full md:w-auto">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-amber-500/15 text-amber-300 border border-amber-500/30 flex items-center justify-center font-bold text-2xl sm:text-3xl shadow-inner shrink-0">
                        🔔
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-lg sm:text-2xl font-black tracking-tight text-white leading-snug">
                                Centro de Notificaciones y Aprobaciones
                            </h2>
                            <span id="notif-badge-pill" class="px-2.5 py-0.5 rounded-full text-3xs font-black bg-amber-500/20 text-amber-300 border border-amber-500/30 shrink-0">
                                Cargando...
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 mt-1 font-medium max-w-2xl line-clamp-3 sm:line-clamp-none">
                            ${state.userRole === 'admin' 
                                ? 'Monitoreo y resolución centralizada de préstamos de los 3 laboratorios (Química, Sistemas y Oficina), cambios de inventario y dispositivos autorizados.'
                                : 'Historial de tus solicitudes enviadas, estado de aprobación y requerimientos de corrección solicitados por el administrador.'
                            }
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-stretch sm:self-end md:self-auto shrink-0 justify-end">
                    <button onclick="fetchAndRenderNotifications()" class="w-full sm:w-auto px-3.5 py-2 glass-btn hover:border-teal-400/50 rounded-xl text-xs font-black text-white transition flex items-center justify-center gap-2 cursor-pointer shadow-sm" title="Refrescar datos">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-teal-400"></i>
                        <span>Actualizar</span>
                    </button>
                </div>
            </div>

            <!-- Fila de Tarjetas KPI / Métricas Globales -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3" id="notif-kpi-container">
                <div onclick="switchNotifTab('all_pending')" class="glass-card rounded-2xl p-3 sm:p-3.5 border border-white/10 hover:border-amber-400/40 transition cursor-pointer flex flex-col justify-between min-h-[72px] sm:min-h-[80px]">
                    <span class="text-3xs font-bold text-slate-400 uppercase tracking-wider truncate">Total Pendientes</span>
                    <div class="flex items-baseline justify-between mt-1">
                        <span class="text-xl sm:text-2xl font-black text-amber-400" id="kpi-total-pending">-</span>
                        <span class="text-3xs text-amber-400/70 font-semibold">Global</span>
                    </div>
                </div>
                <div onclick="switchNotifTab('loans', 'inventario')" class="glass-card rounded-2xl p-3 sm:p-3.5 border border-white/10 hover:border-cyan-400/40 transition cursor-pointer flex flex-col justify-between min-h-[72px] sm:min-h-[80px]">
                    <span class="text-3xs font-bold text-cyan-300 uppercase tracking-wider truncate">🧪 Química</span>
                    <div class="flex items-baseline justify-between mt-1">
                        <span class="text-xl sm:text-2xl font-black text-cyan-400" id="kpi-chem-pending">-</span>
                        <span class="text-3xs text-slate-400 font-semibold truncate">Préstamos</span>
                    </div>
                </div>
                <div onclick="switchNotifTab('loans', 'sistemas')" class="glass-card rounded-2xl p-3 sm:p-3.5 border border-white/10 hover:border-indigo-400/40 transition cursor-pointer flex flex-col justify-between min-h-[72px] sm:min-h-[80px]">
                    <span class="text-3xs font-bold text-indigo-300 uppercase tracking-wider truncate">💻 Sistemas</span>
                    <div class="flex items-baseline justify-between mt-1">
                        <span class="text-xl sm:text-2xl font-black text-indigo-400" id="kpi-sis-pending">-</span>
                        <span class="text-3xs text-slate-400 font-semibold truncate">Préstamos</span>
                    </div>
                </div>
                <div onclick="switchNotifTab('loans', 'oficina')" class="glass-card rounded-2xl p-3 sm:p-3.5 border border-white/10 hover:border-emerald-400/40 transition cursor-pointer flex flex-col justify-between min-h-[72px] sm:min-h-[80px]">
                    <span class="text-3xs font-bold text-emerald-300 uppercase tracking-wider truncate">🏢 Oficina</span>
                    <div class="flex items-baseline justify-between mt-1">
                        <span class="text-xl sm:text-2xl font-black text-emerald-400" id="kpi-ofc-pending">-</span>
                        <span class="text-3xs text-slate-400 font-semibold truncate">Préstamos</span>
                    </div>
                </div>
                <div onclick="switchNotifTab('requests')" class="glass-card rounded-2xl p-3 sm:p-3.5 border border-white/10 hover:border-teal-400/40 transition cursor-pointer flex flex-col justify-between min-h-[72px] sm:min-h-[80px]">
                    <span class="text-3xs font-bold text-teal-300 uppercase tracking-wider truncate">📝 Inventario</span>
                    <div class="flex items-baseline justify-between mt-1">
                        <span class="text-xl sm:text-2xl font-black text-teal-400" id="kpi-requests-pending">-</span>
                        <span class="text-3xs text-slate-400 font-semibold truncate">Cambios</span>
                    </div>
                </div>
                <div onclick="switchNotifTab('devices')" class="glass-card rounded-xl p-3 sm:p-3.5 border border-white/10 hover:border-sky-400/40 transition cursor-pointer flex flex-col justify-between min-h-[72px] sm:min-h-[80px]">
                    <span class="text-3xs font-bold text-sky-300 uppercase tracking-wider truncate">📱 Dispositivos</span>
                    <div class="flex items-baseline justify-between mt-1">
                        <span class="text-xl sm:text-2xl font-black text-sky-400" id="kpi-devices-pending">-</span>
                        <span class="text-3xs text-slate-400 font-semibold truncate">Espera</span>
                    </div>
                </div>
            </div>

            <!-- Navegación de Pestañas Principales con scroll horizontal suave en móvil -->
            <div class="glass-card rounded-3xl border border-white/10 shadow-xl overflow-hidden">
                <div class="p-3 sm:p-4 border-b border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white/5">
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 -mx-1 px-1 flex-nowrap sm:flex-wrap" id="notif-tab-buttons">
                        <button onclick="switchNotifTab('all_pending')" id="tab-btn-all_pending" class="notif-tab-btn shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 cursor-pointer bg-amber-500 text-slate-950 shadow-md">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                            <span>Todos los Pendientes</span>
                            <span id="tab-count-all_pending" class="px-1.5 py-0.2 rounded-full text-3xs font-black bg-slate-950 text-amber-300">0</span>
                        </button>
                        <button onclick="switchNotifTab('loans')" id="tab-btn-loans" class="notif-tab-btn shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 cursor-pointer glass-btn text-slate-300 hover:text-white">
                            <i data-lucide="handshake" class="w-3.5 h-3.5 text-cyan-400"></i>
                            <span>Préstamos Globales</span>
                            <span id="tab-count-loans" class="px-1.5 py-0.2 rounded-full text-3xs font-black bg-white/10 text-white">0</span>
                        </button>
                        <button onclick="switchNotifTab('requests')" id="tab-btn-requests" class="notif-tab-btn shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 cursor-pointer glass-btn text-slate-300 hover:text-white">
                            <i data-lucide="file-edit" class="w-3.5 h-3.5 text-teal-400"></i>
                            <span>Solicitudes de Inventario</span>
                            <span id="tab-count-requests" class="px-1.5 py-0.2 rounded-full text-3xs font-black bg-white/10 text-white">0</span>
                        </button>
                        ${state.userRole === 'admin' ? `
                            <button onclick="switchNotifTab('devices')" id="tab-btn-devices" class="notif-tab-btn shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 cursor-pointer glass-btn text-slate-300 hover:text-white">
                                <i data-lucide="smartphone" class="w-3.5 h-3.5 text-violet-400"></i>
                                <span>Dispositivos Móviles</span>
                                <span id="tab-count-devices" class="px-1.5 py-0.2 rounded-full text-3xs font-black bg-white/10 text-white">0</span>
                            </button>
                        ` : ''}
                    </div>

                    <!-- Subfiltros contextuales (ej. por laboratorio) -->
                    <div id="notif-subfilters-container" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 flex-nowrap sm:flex-wrap shrink-0"></div>
                </div>

                <!-- Lista de Contenido -->
                <div class="divide-y divide-white/5" id="notifications-list-container">
                    <div class="py-16 text-center text-slate-400 font-semibold flex flex-col items-center justify-center gap-3">
                        <i data-lucide="loader-2" class="w-8 h-8 text-teal-400 animate-spin"></i>
                        <span>Cargando centro de notificaciones y aprobaciones...</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Visualización de Foto de Evidencia -->
        <div id="notif-evidence-modal" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden flex items-center justify-center p-4">
            <div class="glass-card-premium rounded-3xl border border-white/15 max-w-2xl w-full p-6 text-white space-y-4 shadow-2xl relative">
                <div class="flex items-center justify-between pb-3 border-b border-white/10">
                    <div class="flex items-center gap-2">
                        <i data-lucide="camera" class="w-5 h-5 text-teal-400"></i>
                        <h4 class="font-black text-sm text-white" id="notif-evidence-title">Evidencia de Devolución</h4>
                    </div>
                    <button onclick="closeEvidenceModal()" class="p-1.5 glass-btn rounded-xl text-slate-400 hover:text-white cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <div class="rounded-2xl overflow-hidden bg-slate-900 border border-white/10 max-h-[70vh] flex items-center justify-center">
                    <img id="notif-evidence-img" src="" alt="Evidencia" class="w-full h-auto max-h-[70vh] object-contain">
                </div>
                <div class="flex justify-end pt-2">
                    <button onclick="closeEvidenceModal()" class="px-5 py-2 glass-btn rounded-xl text-xs font-extrabold text-white cursor-pointer">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    `;

    if (window.lucide) window.lucide.createIcons();
    await fetchAndRenderNotifications();
}

async function fetchAndRenderNotifications() {
    const listContainer = document.getElementById('notifications-list-container');
    if (!listContainer) return;

    try {
        const fetchLoans = state.userRole === 'admin' 
            ? originalFetch('/api/loans/global').then(r => r.json()).catch(() => ({ status: 'error', data: [] }))
            : originalFetch('/api/loans').then(r => r.json()).catch(() => ({ status: 'error', data: [] }));

        const fetchRequests = originalFetch('/api/change-requests').then(r => r.json()).catch(() => ({ status: 'error', data: [] }));

        const fetchDevices = state.userRole === 'admin'
            ? originalFetch('/api/auth/devices').then(r => r.json()).catch(() => ({ status: 'error', data: [] }))
            : Promise.resolve({ status: 'success', data: [] });

        const [loansRes, reqRes, devRes] = await Promise.all([fetchLoans, fetchRequests, fetchDevices]);

        // Procesar préstamos
        _notificationsState.loans = (loansRes.status === 'success' && Array.isArray(loansRes.data)) ? loansRes.data : [];
        _notificationsState.metrics = loansRes.metrics || {};

        // Procesar solicitudes de inventario
        _notificationsState.requests = (reqRes.status === 'success' && Array.isArray(reqRes.data)) ? reqRes.data : [];

        // Procesar dispositivos
        _notificationsState.devices = (devRes.status === 'success' && Array.isArray(devRes.data)) ? devRes.data : [];

        // Actualizar contadores KPI
        updateNotifKpis();

        // Renderizar pestaña activa
        renderCurrentNotifTab();

    } catch (err) {
        if (listContainer) {
            listContainer.innerHTML = `<div class="py-16 text-center text-rose-400 font-bold">Error al sincronizar notificaciones: ${err.message}</div>`;
        }
    }
}

function updateNotifKpis() {
    const pendingLoans = _notificationsState.loans.filter(l => 
        l.status === 'Pendiente Aprobación Admin' || 
        l.status === 'Pendiente Verificación Admin' || 
        l.status === 'Requiere Atención'
    );

    const chemPending = pendingLoans.filter(l => l.inventory_id === 'inventario').length;
    const sisPending = pendingLoans.filter(l => l.inventory_id === 'sistemas').length;
    const ofcPending = pendingLoans.filter(l => l.inventory_id === 'oficina').length;

    const pendingRequests = _notificationsState.requests.filter(r => r.status === 'PENDIENTE');
    const pendingDevices = _notificationsState.devices.filter(d => d.status === 'PENDING' || d.status === 'PENDIENTE');

    const totalPending = pendingLoans.length + pendingRequests.length + pendingDevices.length;

    const totalEl = document.getElementById('kpi-total-pending');
    const chemEl = document.getElementById('kpi-chem-pending');
    const sisEl = document.getElementById('kpi-sis-pending');
    const ofcEl = document.getElementById('kpi-ofc-pending');
    const reqEl = document.getElementById('kpi-requests-pending');
    const devEl = document.getElementById('kpi-devices-pending');
    const pillEl = document.getElementById('notif-badge-pill');

    if (totalEl) totalEl.textContent = totalPending;
    if (chemEl) chemEl.textContent = chemPending;
    if (sisEl) sisEl.textContent = sisPending;
    if (ofcEl) ofcEl.textContent = ofcPending;
    if (reqEl) reqEl.textContent = pendingRequests.length;
    if (devEl) devEl.textContent = pendingDevices.length;

    if (pillEl) {
        pillEl.textContent = `${totalPending} pendiente${totalPending === 1 ? '' : 's'}`;
        pillEl.className = totalPending > 0
            ? 'px-2.5 py-0.5 rounded-full text-3xs font-black bg-rose-500/20 text-rose-300 border border-rose-500/30 animate-pulse'
            : 'px-2.5 py-0.5 rounded-full text-3xs font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
    }

    // Actualizar badges en pestañas
    const tabAll = document.getElementById('tab-count-all_pending');
    const tabLoans = document.getElementById('tab-count-loans');
    const tabRequests = document.getElementById('tab-count-requests');
    const tabDevices = document.getElementById('tab-count-devices');

    if (tabAll) tabAll.textContent = totalPending;
    if (tabLoans) tabLoans.textContent = pendingLoans.length;
    if (tabRequests) tabRequests.textContent = pendingRequests.length;
    if (tabDevices) tabDevices.textContent = pendingDevices.length;
}

function switchNotifTab(tabName, labFilter = 'all') {
    _notificationsState.activeTab = tabName;
    if (labFilter) _notificationsState.labFilter = labFilter;

    // Actualizar estilos de los botones de pestañas
    const tabs = ['all_pending', 'loans', 'requests', 'devices'];
    tabs.forEach(t => {
        const btn = document.getElementById(`tab-btn-${t}`);
        if (btn) {
            if (t === tabName) {
                btn.className = 'notif-tab-btn shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 cursor-pointer bg-amber-500 text-slate-950 shadow-md';
                const countBadge = document.getElementById(`tab-count-${t}`);
                if (countBadge) countBadge.className = 'px-1.5 py-0.2 rounded-full text-3xs font-black bg-slate-950 text-amber-300';
            } else {
                btn.className = 'notif-tab-btn shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 cursor-pointer glass-btn text-slate-300 hover:text-white';
                const countBadge = document.getElementById(`tab-count-${t}`);
                if (countBadge) countBadge.className = 'px-1.5 py-0.2 rounded-full text-3xs font-black bg-white/10 text-white';
            }
        }
    });

    renderCurrentNotifTab();
}

function renderCurrentNotifTab() {
    const listContainer = document.getElementById('notifications-list-container');
    const subfiltersContainer = document.getElementById('notif-subfilters-container');
    if (!listContainer) return;

    // Renderizar subfiltros según pestaña
    if (subfiltersContainer) {
        if (_notificationsState.activeTab === 'loans' || _notificationsState.activeTab === 'all_pending') {
            subfiltersContainer.innerHTML = `
                <div class="flex items-center gap-1.5">
                    <span class="text-3xs font-bold uppercase text-slate-400">Lab:</span>
                    <button onclick="setLabFilter('all')" class="px-2.5 py-1 rounded-lg text-3xs font-extrabold cursor-pointer transition ${_notificationsState.labFilter === 'all' ? 'bg-teal-500 text-slate-950 font-black' : 'glass-btn text-slate-300'}">Todos</button>
                    <button onclick="setLabFilter('inventario')" class="px-2.5 py-1 rounded-lg text-3xs font-extrabold cursor-pointer transition ${_notificationsState.labFilter === 'inventario' ? 'bg-cyan-500 text-slate-950 font-black' : 'glass-btn text-slate-300'}">🧪 Química</button>
                    <button onclick="setLabFilter('sistemas')" class="px-2.5 py-1 rounded-lg text-3xs font-extrabold cursor-pointer transition ${_notificationsState.labFilter === 'sistemas' ? 'bg-indigo-500 text-slate-950 font-black' : 'glass-btn text-slate-300'}">💻 Sistemas</button>
                    <button onclick="setLabFilter('oficina')" class="px-2.5 py-1 rounded-lg text-3xs font-extrabold cursor-pointer transition ${_notificationsState.labFilter === 'oficina' ? 'bg-emerald-500 text-slate-950 font-black' : 'glass-btn text-slate-300'}">🏢 Oficina</button>
                </div>
            `;
        } else {
            subfiltersContainer.innerHTML = '';
        }
    }

    if (_notificationsState.activeTab === 'all_pending') {
        renderAllPendingTab(listContainer);
    } else if (_notificationsState.activeTab === 'loans') {
        renderLoansTab(listContainer);
    } else if (_notificationsState.activeTab === 'requests') {
        renderRequestsTab(listContainer);
    } else if (_notificationsState.activeTab === 'devices') {
        renderDevicesTab(listContainer);
    }

    if (window.lucide) window.lucide.createIcons();
}

function setLabFilter(labId) {
    _notificationsState.labFilter = labId;
    renderCurrentNotifTab();
}

// ── PESTAÑA 1: TODOS LOS PENDIENTES ────────────────────────────────
function renderAllPendingTab(container) {
    let pendingLoans = _notificationsState.loans.filter(l => 
        l.status === 'Pendiente Aprobación Admin' || 
        l.status === 'Pendiente Verificación Admin' || 
        l.status === 'Requiere Atención'
    );

    if (_notificationsState.labFilter !== 'all') {
        pendingLoans = pendingLoans.filter(l => l.inventory_id === _notificationsState.labFilter);
    }

    const pendingRequests = _notificationsState.requests.filter(r => r.status === 'PENDIENTE');
    const pendingDevices = _notificationsState.devices.filter(d => d.status === 'PENDING' || d.status === 'PENDIENTE');

    const totalCount = pendingLoans.length + pendingRequests.length + pendingDevices.length;

    if (totalCount === 0) {
        container.innerHTML = `
            <div class="py-20 text-center text-slate-400">
                <i data-lucide="check-check" class="w-14 h-14 text-emerald-400/80 mx-auto mb-3"></i>
                <h3 class="font-black text-lg text-white">¡No hay aprobaciones pendientes!</h3>
                <p class="text-xs text-slate-400 mt-1 font-medium">Todos los préstamos, cambios de inventario y dispositivos se encuentran al día.</p>
            </div>
        `;
        return;
    }

    let html = '';

    // 1. Renderizar Préstamos Pendientes
    if (pendingLoans.length > 0) {
        html += `
            <div class="p-4 bg-amber-500/10 border-b border-white/5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="handshake" class="w-4 h-4 text-amber-400"></i>
                    <span class="text-xs font-black uppercase tracking-wider text-amber-300">Préstamos Pendientes de Acción (${pendingLoans.length})</span>
                </div>
            </div>
        `;
        html += pendingLoans.map(l => buildLoanCardHtml(l)).join('');
    }

    // 2. Renderizar Solicitudes de Inventario Pendientes
    if (pendingRequests.length > 0) {
        html += `
            <div class="p-4 bg-teal-500/10 border-b border-white/5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="file-edit" class="w-4 h-4 text-teal-400"></i>
                    <span class="text-xs font-black uppercase tracking-wider text-teal-300">Solicitudes de Inventario (${pendingRequests.length})</span>
                </div>
            </div>
        `;
        html += pendingRequests.map(r => buildRequestCardHtml(r)).join('');
    }

    // 3. Renderizar Dispositivos Pendientes
    if (pendingDevices.length > 0) {
        html += `
            <div class="p-4 bg-violet-500/10 border-b border-white/5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="smartphone" class="w-4 h-4 text-violet-400"></i>
                    <span class="text-xs font-black uppercase tracking-wider text-violet-300">Dispositivos en Espera de Aprobación (${pendingDevices.length})</span>
                </div>
            </div>
        `;
        html += pendingDevices.map(d => buildDeviceCardHtml(d)).join('');
    }

    container.innerHTML = html;
}

// ── PESTAÑA 2: PRÉSTAMOS GLOBALES ──────────────────────────────────
function renderLoansTab(container) {
    let list = _notificationsState.loans;
    if (_notificationsState.labFilter !== 'all') {
        list = list.filter(l => l.inventory_id === _notificationsState.labFilter);
    }

    if (list.length === 0) {
        container.innerHTML = `
            <div class="py-20 text-center text-slate-400">
                <i data-lucide="handshake" class="w-14 h-14 text-slate-500 mx-auto mb-3"></i>
                <h3 class="font-black text-lg text-white">Sin préstamos registrados</h3>
                <p class="text-xs text-slate-400 mt-1 font-medium">No se encontraron préstamos en el filtro seleccionado.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = list.map(l => buildLoanCardHtml(l)).join('');
}

// ── PESTAÑA 3: SOLICITUDES DE INVENTARIO ───────────────────────────
function renderRequestsTab(container) {
    const list = _notificationsState.requests;
    if (list.length === 0) {
        container.innerHTML = `
            <div class="py-20 text-center text-slate-400">
                <i data-lucide="inbox" class="w-14 h-14 text-slate-500 mx-auto mb-3"></i>
                <h3 class="font-black text-lg text-white">Sin Solicitudes de Inventario</h3>
                <p class="text-xs text-slate-400 mt-1 font-medium">No hay modificaciones pendientes ni historial de solicitudes registrado.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = list.map(r => buildRequestCardHtml(r)).join('');
}

// ── PESTAÑA 4: DISPOSITIVOS MÓVILES ───────────────────────────────
function renderDevicesTab(container) {
    const list = _notificationsState.devices;
    if (list.length === 0) {
        container.innerHTML = `
            <div class="py-20 text-center text-slate-400">
                <i data-lucide="smartphone" class="w-14 h-14 text-slate-500 mx-auto mb-3"></i>
                <h3 class="font-black text-lg text-white">Sin dispositivos registrados</h3>
                <p class="text-xs text-slate-400 mt-1 font-medium">Ningún dispositivo móvil ha solicitado vinculación recientemente.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = list.map(d => buildDeviceCardHtml(d)).join('');
}

// ── CONSTRUCTORES DE HTML DE TARJETAS ──────────────────────────────

function buildLoanCardHtml(l) {
    const invId = l.inventory_id || 'inventario';
    const labName = l.inventory_short_name || 'Química';
    const labColor = l.inventory_color || '#06b6d4';
    const dateStr = l.loan_date ? l.loan_date.slice(0, 16).replace('T', ' ') : (l.created_at || '');

    // Estilos de badge por estado de préstamo
    let statusBadge = '';
    const st = l.status;
    if (st === 'Pendiente Aprobación Admin') {
        statusBadge = `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase tracking-wider bg-amber-500/20 text-amber-300 border border-amber-500/40 animate-pulse">⏳ Pendiente Aprobación Admin</span>`;
    } else if (st === 'Pendiente Verificación Admin') {
        statusBadge = `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase tracking-wider bg-sky-500/20 text-sky-300 border border-sky-500/40 animate-pulse">📷 Verificación de Devolución</span>`;
    } else if (st === 'Requiere Atención') {
        statusBadge = `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase tracking-wider bg-rose-500/20 text-rose-300 border border-rose-500/40">⚠️ Requiere Atención</span>`;
    } else if (st === 'Prestado') {
        statusBadge = `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">🟢 Prestado (Activo)</span>`;
    } else if (st === 'Devuelto') {
        statusBadge = `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase tracking-wider bg-slate-500/20 text-slate-300 border border-slate-500/40">✅ Concluido</span>`;
    } else if (st === 'Rechazado') {
        statusBadge = `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase tracking-wider bg-rose-500/20 text-rose-400 border border-rose-500/40">✕ Rechazado</span>`;
    } else {
        statusBadge = `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase tracking-wider bg-white/10 text-white">${escHtml(st)}</span>`;
    }

    // Botones de acción del administrador
    let adminActionsHtml = '';
    if (state.userRole === 'admin') {
        if (st === 'Pendiente Aprobación Admin') {
            adminActionsHtml = `
                <div class="flex flex-col sm:flex-row gap-2 pt-3 border-t border-white/10 mt-3">
                    <button onclick="executeLoanAction('${invId}', ${l.id}, 'approve_loan')" class="w-full sm:w-auto px-4 py-2.5 bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-600 hover:to-emerald-700 text-slate-950 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 shadow-md cursor-pointer">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        <span>Aprobar Préstamo</span>
                    </button>
                    <button onclick="promptLoanReject('${invId}', ${l.id})" class="w-full sm:w-auto px-4 py-2.5 glass-btn text-rose-300 hover:text-rose-200 border-rose-500/40 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="x-circle" class="w-4 h-4"></i>
                        <span>Rechazar</span>
                    </button>
                </div>
            `;
        } else if (st === 'Pendiente Verificación Admin') {
            adminActionsHtml = `
                <div class="flex flex-col sm:flex-row gap-2 pt-3 border-t border-white/10 mt-3">
                    <button onclick="executeLoanAction('${invId}', ${l.id}, 'approve_return')" class="w-full sm:w-auto px-4 py-2.5 bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-600 hover:to-emerald-700 text-slate-950 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 shadow-md cursor-pointer">
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                        <span>Aprobar Devolución (Concluir)</span>
                    </button>
                    <button onclick="promptLoanReturnObservation('${invId}', ${l.id})" class="w-full sm:w-auto px-4 py-2.5 glass-btn text-amber-300 hover:text-amber-200 border-amber-500/40 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                        <span>Observar Devolución</span>
                    </button>
                </div>
            `;
        } else if (st === 'Requiere Atención') {
            adminActionsHtml = `
                <div class="flex flex-col sm:flex-row gap-2 pt-3 border-t border-white/10 mt-3">
                    <button onclick="executeLoanAction('${invId}', ${l.id}, 'approve_return')" class="w-full sm:w-auto px-4 py-2.5 bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-600 hover:to-emerald-700 text-slate-950 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 shadow-md cursor-pointer">
                        <i data-lucide="check-check" class="w-4 h-4"></i>
                        <span>Subsanar y Concluir</span>
                    </button>
                </div>
            `;
        }
    }

    // Botón de ver foto de evidencia si existe
    const hasPhoto = l.return_photo || l.image_path;
    const photoBtnHtml = hasPhoto ? `
        <button onclick="openEvidenceModal('${l.return_photo || l.image_path}', 'Evidencia de ${escHtml(l.item_name)}')" class="px-3 py-1.5 glass-btn hover:border-sky-400/50 text-sky-300 rounded-xl text-3xs font-black transition flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="camera" class="w-3.5 h-3.5"></i>
            <span>Ver Evidencia Fotográfica</span>
        </button>
    ` : '';

    // Observaciones o motivo de rechazo previo
    const reasonHtml = l.rejection_reason ? `
        <div class="bg-rose-500/15 border border-rose-500/30 rounded-2xl p-3 mt-2 text-xs flex gap-2.5 items-start">
            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-400 shrink-0 mt-0.5"></i>
            <div>
                <span class="text-3xs font-black uppercase text-rose-300 block">Observación Registrada</span>
                <p class="font-medium text-slate-200 mt-0.5">${escHtml(l.rejection_reason)}</p>
            </div>
        </div>
    ` : '';

    return `
        <div class="p-5 flex flex-col gap-2 hover:bg-white/5 transition relative overflow-hidden text-white">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-1 rounded-lg text-3xs font-black uppercase tracking-wider text-slate-950 shadow-sm" style="background-color: ${labColor}">
                        ${escHtml(labName)}
                    </span>
                    ${statusBadge}
                    <span class="text-xs text-slate-400 font-semibold">${dateStr}</span>
                </div>
                <span class="text-xs text-cyan-400 font-mono font-black uppercase">#PR-${l.id}</span>
            </div>

            <div class="mt-2">
                <h4 class="font-black text-base text-white flex items-center gap-2 flex-wrap">
                    <span>${escHtml(l.item_name)}</span>
                    <span class="text-xs font-extrabold text-teal-400 bg-teal-500/15 border border-teal-500/30 px-2 py-0.5 rounded-lg">
                        Cant: ${l.quantity || 1}
                    </span>
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 mt-2 text-xs text-slate-300 font-medium">
                    <div>
                        <span class="text-3xs uppercase tracking-wider text-slate-400 block font-bold">Solicitante / Responsable:</span>
                        <strong class="text-white font-extrabold">${escHtml(l.borrower_name || '-')}</strong>
                        ${l.borrower_type ? `<span class="text-3xs text-slate-400"> (${escHtml(l.borrower_type)})</span>` : ''}
                    </div>
                    <div>
                        <span class="text-3xs uppercase tracking-wider text-slate-400 block font-bold">Matrícula / Carrera:</span>
                        <span class="text-slate-200">${escHtml(l.borrower_id || '-')} ${l.career ? `| ${escHtml(l.career)}` : ''}</span>
                    </div>
                    <div>
                        <span class="text-3xs uppercase tracking-wider text-slate-400 block font-bold">Propósito / Práctica:</span>
                        <span class="text-slate-200">${escHtml(l.purpose || l.notes || 'Préstamo regular')}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between mt-1 flex-wrap gap-2">
                <span class="text-3xs text-slate-400 font-medium">${escHtml(l.elapsed_time || '')}</span>
                ${photoBtnHtml}
            </div>

            ${reasonHtml}
            ${adminActionsHtml}
        </div>
    `;
}

function buildRequestCardHtml(req) {
    const dateStr = new Date(req.created_at + 'Z').toLocaleString('es-MX', { timeZone: 'America/Mexico_City' });
    
    let statusColor = 'bg-teal-500/15 text-teal-300 border-teal-500/30';
    let statusLabel = req.status;
    if (req.status === 'PENDIENTE') {
        statusColor = 'bg-amber-500/15 text-amber-400 border-amber-500/30';
        statusLabel = 'Pendiente Aprobación';
    } else if (req.status === 'APROBADO') {
        statusColor = 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
        statusLabel = 'Aprobado';
    } else if (req.status === 'CORRECCION') {
        statusColor = 'bg-rose-500/15 text-rose-300 border-rose-500/30';
        statusLabel = 'Requiere Corrección';
    }

    let typeLabel = req.type;
    if (req.type === 'substances') typeLabel = 'Sustancia / Reactivo';
    else if (req.type === 'chemical_materials') typeLabel = 'Material Químico';
    else if (req.type === 'didactic_materials') typeLabel = 'Material Didáctico';
    else if (req.type.startsWith('consulta_')) typeLabel = `Consulta: ${req.type.replace('consulta_', '').toUpperCase()}`;

    const adminActionsHtml = (state.userRole === 'admin' && req.status === 'PENDIENTE') ? `
        <div class="flex flex-wrap gap-2.5 pt-3 border-t border-white/10 mt-3">
            <button onclick="approveRequest(${req.id})" class="px-4 py-2 bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-600 hover:to-emerald-700 text-slate-950 rounded-xl text-xs font-black transition flex items-center gap-1.5 shadow-md cursor-pointer">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Aprobar y Aplicar</span>
            </button>
            <button onclick="showRejectInput(${req.id})" class="px-4 py-2 glass-btn text-rose-300 hover:text-rose-200 border-rose-500/40 rounded-xl text-xs font-black transition flex items-center gap-1.5 cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
                <span>Solicitar Corrección</span>
            </button>
        </div>
        <div id="reject-box-${req.id}" class="hidden pt-3 border-t border-white/10 mt-3 space-y-3">
            <label class="block text-3xs font-black uppercase tracking-wider text-slate-300">Instrucciones de corrección para el responsable</label>
            <textarea id="reject-feedback-${req.id}" rows="2" placeholder="Ej. Favor de corregir la concentración o agregar fotografía..." class="w-full glass-input rounded-xl p-3 text-xs font-medium text-white transition"></textarea>
            <div class="flex justify-end gap-2">
                <button onclick="hideRejectInput(${req.id})" class="px-3 py-1.5 glass-btn rounded-xl text-xs font-bold cursor-pointer">Cancelar</button>
                <button onclick="submitRejectRequest(${req.id})" class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-black shadow-md cursor-pointer">Enviar</button>
            </div>
        </div>
    ` : '';

    const responsableActionsHtml = (state.userRole === 'responsable' && req.status === 'CORRECCION') ? `
        <div class="flex gap-2.5 pt-3 border-t border-white/10 mt-3">
            <button onclick='openRequestCorrectionModal(${JSON.stringify(req).replace(/'/g, "&#39;")})' class="px-4 py-2 bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-600 hover:to-emerald-700 text-slate-950 rounded-xl text-xs font-black transition flex items-center gap-1.5 shadow-md cursor-pointer">
                <i data-lucide="edit-3" class="w-4 h-4"></i>
                <span>Corregir y Re-enviar</span>
            </button>
        </div>
    ` : '';

    const feedbackHtml = req.feedback ? `
        <div class="bg-rose-500/15 border border-rose-500/30 rounded-2xl p-3.5 mt-2 flex gap-3 text-white">
            <i data-lucide="message-square-warning" class="w-5 h-5 text-rose-400 shrink-0 mt-0.5"></i>
            <div>
                <span class="text-3xs font-black uppercase tracking-wider text-rose-300 block">Retroalimentación del Administrador</span>
                <p class="text-xs mt-1 font-medium leading-relaxed">${escHtml(req.feedback)}</p>
            </div>
        </div>
    ` : '';

    let dataFieldsHtml = '';
    try {
        const payload = JSON.parse(req.data);
        dataFieldsHtml = `
            <div class="mt-3 glass-card rounded-2xl p-3.5 border border-white/10 shadow-sm text-white">
                <button onclick="toggleDetails(${req.id})" class="w-full text-left flex justify-between items-center text-xs font-black uppercase tracking-wider opacity-90 hover:opacity-100 outline-none cursor-pointer">
                    <span class="flex items-center gap-2">
                        <i data-lucide="list" class="w-4 h-4 text-teal-400"></i>
                        <span>Campos Propuestos</span>
                    </span>
                    <span class="flex items-center gap-1 text-teal-400 font-bold" id="details-arrow-text-${req.id}">
                        <span>Mostrar</span>
                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                    </span>
                </button>
                <div id="details-container-${req.id}" class="hidden mt-3 text-xs space-y-2 border-t border-white/10 pt-3 max-h-60 overflow-y-auto no-scrollbar">
                    ${Object.entries(payload).map(([k, v]) => {
                        const friendlyKey = escHtml(k.replace(/_/g, ' ').toUpperCase());
                        const displayVal = v === null ? '-' : (typeof v === 'object' ? escHtml(JSON.stringify(v)) : escHtml(v));
                        return `
                            <div class="flex justify-between items-start gap-4 p-2 rounded-xl glass-pill border border-white/10">
                                <span class="font-bold text-slate-300 shrink-0">${friendlyKey}:</span>
                                <span class="font-bold break-all text-right text-white">${displayVal}</span>
                            </div>
                        `;
                    }).join('')}
                </div>
            </div>
        `;
    } catch {}

    return `
        <div class="p-5 flex flex-col gap-2 hover:bg-white/5 transition relative overflow-hidden text-white">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="px-3 py-1 rounded-xl border text-3xs font-black uppercase tracking-wider ${statusColor}">
                        ${statusLabel}
                    </span>
                    <span class="text-xs text-slate-400 font-semibold">${dateStr}</span>
                </div>
                <span class="text-xs text-amber-400 font-mono font-black uppercase">#REQ-${req.id}</span>
            </div>

            <div class="mt-2">
                <h4 class="font-black text-base text-white">
                    ${escHtml(req.action)} de ${escHtml(typeLabel)}
                </h4>
                <p class="text-xs text-slate-400 font-medium mt-1">
                    Elemento: <strong class="font-black text-white">${escHtml(req.target_name || `ID ${req.target_id || '-'}`)}</strong>
                    ${state.userRole === 'admin' ? ` | Solicitado por: <strong class="text-teal-400 font-black">${escHtml(req.requester_username)}</strong>` : ''}
                </p>
            </div>

            ${dataFieldsHtml}
            ${feedbackHtml}
            ${adminActionsHtml}
            ${responsableActionsHtml}
        </div>
    `;
}

function buildDeviceCardHtml(dev) {
    const isPending = dev.status === 'PENDING' || dev.status === 'PENDIENTE';
    const isApproved = dev.status === 'APPROVED';

    let statusPill = isPending
        ? `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase bg-amber-500/20 text-amber-300 border border-amber-500/40 animate-pulse">⏳ En Sala de Espera</span>`
        : (isApproved 
            ? `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">🟢 Autorizado</span>`
            : `<span class="px-3 py-1 rounded-xl text-3xs font-black uppercase bg-rose-500/20 text-rose-300 border border-rose-500/40">✕ Bloqueado</span>`);

    return `
        <div class="p-5 flex flex-col gap-2 hover:bg-white/5 transition relative text-white">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <i data-lucide="smartphone" class="w-4 h-4 text-violet-400"></i>
                    <strong class="text-sm font-extrabold text-white">${escHtml(dev.alias || 'Dispositivo Móvil')}</strong>
                    ${statusPill}
                </div>
                <span class="text-xs text-slate-400 font-mono">${dev.created_at || ''}</span>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-white/10 mt-2">
                <span class="text-3xs text-slate-400 font-medium">Identificador ID: ${dev.id}</span>
                <div class="flex items-center gap-2">
                    ${isPending || !isApproved ? `
                        <button onclick="executeDeviceAction(${dev.id}, 'approve')" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-black transition flex items-center gap-1.5 cursor-pointer shadow-sm">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            <span>Autorizar Acceso</span>
                        </button>
                    ` : `
                        <button onclick="executeDeviceAction(${dev.id}, 'reject')" class="px-3.5 py-1.5 glass-btn text-rose-300 hover:text-rose-200 rounded-xl text-xs font-black transition flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="slash" class="w-3.5 h-3.5"></i>
                            <span>Bloquear</span>
                        </button>
                    `}
                    <button onclick="executeDeviceAction(${dev.id}, 'delete')" class="p-1.5 glass-btn text-slate-400 hover:text-rose-400 rounded-xl transition cursor-pointer" title="Eliminar registro">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
}

// ── ACCIONES ADMINISTRATIVAS ───────────────────────────────────────

async function executeLoanAction(invId, loanId, action, reason = '') {
    const confirmMsg = action === 'approve_loan' 
        ? "¿Aprobar este préstamo y marcarlo como 'Prestado'?"
        : (action === 'approve_return' 
            ? "¿Verificar y concluir la devolución de este préstamo?"
            : "¿Confirmar esta acción?");

    if (!confirm(confirmMsg)) return;

    try {
        const res = await originalFetch('/api/loans/global/action', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ inventory_id: invId, loan_id: loanId, action, reason })
        }).then(r => r.json());

        if (res.status === 'success') {
            if (typeof showToast === 'function') showToast(res.message, 'success');
            await fetchAndRenderNotifications();
        } else {
            alert(res.message || "Error al procesar acción sobre préstamo");
        }
    } catch (err) {
        alert("Error de conexión: " + err.message);
    }
}

function promptLoanReject(invId, loanId) {
    const reason = prompt("Ingrese el motivo del rechazo del préstamo:");
    if (!reason || !reason.trim()) return;
    executeLoanAction(invId, loanId, 'reject_loan', reason.trim());
}

function promptLoanReturnObservation(invId, loanId) {
    const reason = prompt("Ingrese la observación o requerimiento de la devolución (ej. material sucio, falta accesorio, etc.):");
    if (!reason || !reason.trim()) return;
    executeLoanAction(invId, loanId, 'reject_return', reason.trim());
}

async function executeDeviceAction(deviceId, action) {
    try {
        const res = await originalFetch(`/api/auth/devices/${deviceId}/${action}`, {
            method: 'POST'
        }).then(r => r.json());

        if (res.status === 'success') {
            if (typeof showToast === 'function') showToast(res.message, 'success');
            await fetchAndRenderNotifications();
        } else {
            alert(res.message);
        }
    } catch (err) {
        alert("Error de conexión: " + err.message);
    }
}

function toggleDetails(reqId) {
    const details = document.getElementById(`details-container-${reqId}`);
    const arrowText = document.getElementById(`details-arrow-text-${reqId}`);
    if (!details || !arrowText) return;

    if (details.classList.contains('hidden')) {
        details.classList.remove('hidden');
        arrowText.innerHTML = `<span>Ocultar</span><i data-lucide="chevron-up" class="w-4 h-4"></i>`;
    } else {
        details.classList.add('hidden');
        arrowText.innerHTML = `<span>Mostrar</span><i data-lucide="chevron-down" class="w-4 h-4"></i>`;
    }
    if (window.lucide) window.lucide.createIcons();
}

async function approveRequest(reqId) {
    if (!confirm("¿Está seguro de aprobar esta solicitud y aplicar los cambios directamente en la base de datos?")) return;
    try {
        const res = await originalFetch(`/api/change-requests/${reqId}/approve`, { method: 'POST' }).then(r => r.json());
        if (res.status === 'success') {
            if (typeof showToast === 'function') showToast("Solicitud aprobada e integrada con éxito.", 'success');
            await fetchAndRenderNotifications();
        } else {
            alert(res.message);
        }
    } catch (err) {
        alert("Error al aprobar solicitud: " + err.message);
    }
}

function showRejectInput(reqId) {
    const box = document.getElementById(`reject-box-${reqId}`);
    if (box) box.classList.remove('hidden');
}

function hideRejectInput(reqId) {
    const box = document.getElementById(`reject-box-${reqId}`);
    if (box) box.classList.add('hidden');
}

async function submitRejectRequest(reqId) {
    const feedbackEl = document.getElementById(`reject-feedback-${reqId}`);
    const feedback = feedbackEl ? feedbackEl.value.trim() : '';

    if (!feedback) {
        alert("Por favor ingrese las observaciones para la corrección.");
        return;
    }

    try {
        const res = await originalFetch(`/api/change-requests/${reqId}/reject`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ feedback })
        }).then(r => r.json());

        if (res.status === 'success') {
            if (typeof showToast === 'function') showToast("Solicitud devuelta al responsable para corrección.", 'info');
            await fetchAndRenderNotifications();
        } else {
            alert(res.message);
        }
    } catch (err) {
        alert("Error al procesar devolución: " + err.message);
    }
}

function openRequestCorrectionModal(req) {
    let payload = {};
    try { payload = JSON.parse(req.data); } catch (e) {}
    if (typeof openAddModal === 'function') {
        openAddModal(req.type, payload, req.id);
    }
}

function openEvidenceModal(src, title = 'Evidencia de Devolución') {
    const modal = document.getElementById('notif-evidence-modal');
    const img = document.getElementById('notif-evidence-img');
    const titleEl = document.getElementById('notif-evidence-title');

    if (!modal || !img) return;

    img.src = src;
    if (titleEl) titleEl.textContent = title;
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    if (window.lucide) window.lucide.createIcons();
}

function closeEvidenceModal() {
    const modal = document.getElementById('notif-evidence-modal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
}
