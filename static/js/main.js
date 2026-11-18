// Interceptor global para fetch
const originalFetch = window.fetch;
window.fetch = async function() {
    let [resource, config] = arguments;
    const url = typeof resource === 'string' ? resource : (resource && resource.url ? resource.url : String(resource));
    
    if (url.includes('/api/')) {
        config = config || {};
        if (!config.headers) {
            config.headers = {};
        }
        const invId = localStorage.getItem('inventory_id') || 'inventario';
        if (config.headers instanceof Headers) {
            config.headers.append('X-Inventory-Id', invId);
        } else {
            config.headers['X-Inventory-Id'] = invId;
        }
    }
    return originalFetch(resource, config);
};

window.toggleSidebarGroup = function(groupId, forceOpen = null) {
    const group = document.getElementById(groupId);
    if (!group) return;
    const isExpanded = group.classList.contains('expanded');
    const shouldOpen = forceOpen !== null ? forceOpen : !isExpanded;
    if (shouldOpen) {
        group.classList.add('expanded');
    } else {
        group.classList.remove('expanded');
    }
};

function updateMobileBottomNavActive() {
    const route = state.activeRoute || window.location.hash || '#/';
    const currentInventory = localStorage.getItem('inventory_id') || 'inventario';
    
    // Ajustar href del botón de inventario según el espacio seleccionado
    const mobInv = document.getElementById('mob-nav-inventory');
    if (mobInv) {
        mobInv.href = (currentInventory === 'inventario') ? '#/substances' : '#/chemical-materials';
    }

    document.querySelectorAll('.mobile-bottom-nav-item').forEach(el => el.classList.remove('active'));

    if (route === '#/' || route === '') {
        const h = document.getElementById('mob-nav-home');
        if (h) h.classList.add('active');
    } else if (route.startsWith('#/substances') || route.startsWith('#/chemical-materials') || route.startsWith('#/didactic-materials') || route.startsWith('#/cabinet') || route.startsWith('#/equipos')) {
        const inv = document.getElementById('mob-nav-inventory');
        if (inv) inv.classList.add('active');
    } else if (route.startsWith('#/scan-qr')) {
        const sc = document.getElementById('mob-nav-scan');
        if (sc) sc.classList.add('active');
    } else if (route.startsWith('#/notifications')) {
        const notif = document.getElementById('mob-nav-notifications');
        if (notif) notif.classList.add('active');
    }
}

function setActiveTab(id) {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    const tab = document.getElementById(id);
    if (tab) {
        tab.classList.add('active');
        const parentGroup = tab.closest('.nav-group');
        if (parentGroup) {
            parentGroup.classList.add('expanded');
        }
    }
    updateMobileBottomNavActive();
}

function router() {
    state.activeRoute = window.location.hash || '#/';
    if (typeof window.closeMobileSidebar === 'function') {
        window.closeMobileSidebar();
    }
    updateMobileBottomNavActive();

    const currentInventory = localStorage.getItem('inventory_id') || 'inventario';
    const isLab = currentInventory === 'inventario';

    // Manejo visual del menú lateral según inventario
    const navSub = document.getElementById('nav-substances');
    const navChem = document.getElementById('nav-chem-materials');
    const navDid = document.getElementById('nav-did-materials');
    const navEquipos = document.getElementById('nav-equipos');
    const navConsulta = document.getElementById('nav-consulta');
    const navSga = document.getElementById('nav-sga-labels');

    if (navChem) {
        navChem.classList.remove('hidden');
        const chemText = navChem.querySelector('span');
        if (chemText) {
            if (currentInventory === 'oficina') chemText.textContent = 'Materiales y Bienes de Oficina';
            else if (currentInventory === 'sistemas') chemText.textContent = 'Materiales y Equipos de Sistemas';
            else chemText.textContent = 'Materiales Químicos';
        }
    }

    if (isLab) {
        if(navSub) navSub.classList.remove('hidden');
        if(navDid) navDid.classList.remove('hidden');
        if(navConsulta) navConsulta.classList.remove('hidden');
        if(navSga) navSga.classList.remove('hidden');
        if(navEquipos) navEquipos.classList.add('hidden');
    } else {
        if(navSub) navSub.classList.add('hidden');
        if(navDid) navDid.classList.add('hidden');
        if(navConsulta) navConsulta.classList.add('hidden');
        if(navSga) navSga.classList.remove('hidden');
        if(navEquipos) navEquipos.classList.add('hidden');
    }

    // Rutas accesibles sin iniciar sesión (solo lectura)
    const allowedLoggedOutRoutes = [
        '#/substances',
        '#/chemical-materials',
        '#/didactic-materials',
        '#/equipos',
        '#/scan-qr',
        '#/warehouse',
        '#/loans',
        '#/settings',
        '#/sga-labels'
        // NOTA: '#/inventory-check' NO está aquí — requiere sesión activa
    ];

    if (!state.isLoggedIn) {
        // Si no ha iniciado sesión, solo se permiten las vistas de elementos y escanear QR
        const isAllowed = allowedLoggedOutRoutes.some(route => state.activeRoute.startsWith(route));
        if (!isAllowed) {
            window.location.hash = isLab ? '#/substances' : '#/chemical-materials';
            return;
        }
    } else {
        // Con sesión iniciada
        if (state.userRole === 'responsable') {
            // El responsable no puede ver el panel de base de datos, los usuarios, ni el historial de cambios
            if (state.activeRoute.startsWith('#/backup') || state.activeRoute.startsWith('#/users') || state.activeRoute.startsWith('#/history')) {
                window.location.hash = '#/';
                return;
            }
        }
    }

    // Redirecciones forzadas si intenta entrar a rutas exclusivas de sustancias
    if (!isLab && (state.activeRoute.startsWith('#/substances') || state.activeRoute.startsWith('#/didactic-materials') || state.activeRoute.startsWith('#/consulta'))) {
        window.location.hash = '#/chemical-materials';
        return;
    }
    if (isLab && state.activeRoute.startsWith('#/equipos')) {
        window.location.hash = '#/chemical-materials';
        return;
    }

    try {
        if (typeof stopQrScanner === 'function') stopQrScanner();
    } catch (e) {
        console.warn("Error al detener scanner en cambio de pestaña:", e);
    }
    try {
        if (typeof stopWebcam === 'function') stopWebcam();
    } catch (e) {
        console.warn("Error al detener webcam:", e);
    }

    // Ocultar / mostrar "Chequeo de Inventario" según si hay sesión iniciada
    const navInvCheck = document.getElementById('nav-inventory-check');
    if (navInvCheck) {
        if (state.isLoggedIn) {
            navInvCheck.classList.remove('hidden');
        } else {
            navInvCheck.classList.add('hidden');
        }
    }

    const titleEl = document.getElementById('page-title');
    const mainEl = document.getElementById('main-content');

    if (state.activeRoute === '#/') {
        setActiveTab('nav-dashboard');
        titleEl.textContent = "Panel de Control";
        renderDashboard(mainEl);
    }
    else if (state.activeRoute.startsWith('#/substances')) {
        setActiveTab('nav-substances');
        titleEl.textContent = "Reactivos y Sustancias Químicas";
        const parts = state.activeRoute.split('/');
        if (parts.length === 3) {
            if (window.scrollY > 0) {
                sessionStorage.setItem('substances_scroll_y', window.scrollY.toString());
            }
            renderItemDetail(mainEl, 'substances', parts[2]);
        } else {
            sessionStorage.removeItem('last_navigation_source');
            renderSubstancesList(mainEl);
        }
    }
    else if (state.activeRoute === '#/cabinet') {
        setActiveTab('nav-cabinet');
        titleEl.textContent = "Almacén";
        if (typeof renderCabinetView === 'function') {
            renderCabinetView(mainEl);
        } else {
            mainEl.innerHTML = '<div class="p-8 text-center text-slate-500">Módulo en construcción...</div>';
        }
    }
    else if (state.activeRoute.startsWith('#/chemical-materials')) {
        setActiveTab('nav-chem-materials');
        if (currentInventory === 'oficina') {
            titleEl.textContent = "Materiales y Bienes de Oficina";
        } else if (currentInventory === 'sistemas') {
            titleEl.textContent = "Materiales y Equipos de Sistemas";
        } else {
            titleEl.textContent = "Materiales Químicos";
        }
        const parts = state.activeRoute.split('/');
        if (parts.length === 3) {
            renderItemDetail(mainEl, 'chemical-materials', parts[2]);
        } else {
            renderChemicalMaterialsList(mainEl);
        }
    }
    else if (state.activeRoute.startsWith('#/didactic-materials')) {
        setActiveTab('nav-did-materials');
        titleEl.textContent = "Materiales Didácticos";
        const parts = state.activeRoute.split('/');
        if (parts.length === 3) {
            renderItemDetail(mainEl, 'didactic-materials', parts[2]);
        } else {
            renderDidacticMaterialsList(mainEl);
        }
    }
    else if (state.activeRoute.startsWith('#/equipos')) {
        setActiveTab('nav-equipos');
        titleEl.textContent = "Bienes y Equipos";
        const parts = state.activeRoute.split('/');
        if (parts.length === 3) {
            renderItemDetail(mainEl, 'equipos', parts[2]);
        } else {
            if (typeof renderEquiposList === 'function') {
                renderEquiposList(mainEl);
            } else {
                mainEl.innerHTML = `<div class="p-8 text-center text-red-500 font-bold">Error: renderEquiposList no definido.</div>`;
            }
        }
    }
    else if (state.activeRoute === '#/scan-qr') {
        setActiveTab('nav-scan-qr');
        titleEl.textContent = "Escaneo de Códigos QR";
        renderScanQrView(mainEl);
    }
    else if (state.activeRoute === '#/inventory-check') {
        setActiveTab('nav-inventory-check');
        titleEl.textContent = "Chequeo de Inventario";
        if (typeof renderInventoryCheckView === 'function') {
            renderInventoryCheckView(mainEl);
        }
    }
    else if (state.activeRoute === '#/loans') {
        setActiveTab('nav-loans');
        titleEl.textContent = "Control de Préstamos y Devoluciones";
        renderLoansView(mainEl);
    }
    else if (state.activeRoute === '#/history') {
        setActiveTab('nav-history');
        titleEl.textContent = "Historial de Auditoría";
        renderHistoryView(mainEl);
    }
    else if (state.activeRoute === '#/consulta') {
        setActiveTab('nav-consulta');
        titleEl.textContent = "Centro de Consulta";
        renderConsultaView(mainEl);
    }
    else if (state.activeRoute === '#/sga-labels') {
        setActiveTab('nav-sga-labels');
        titleEl.textContent = "Generador de Etiquetas SGA";
        if (typeof renderSgaLabelsView === 'function') {
            renderSgaLabelsView(mainEl);
        }
    }
    else if (state.activeRoute === '#/backup') {
        setActiveTab('nav-backup');
        titleEl.textContent = "Base de Datos";
        renderBackupView(mainEl);
    }
    else if (state.activeRoute === '#/users') {
        setActiveTab('nav-users');
        titleEl.textContent = "Administración de Usuarios";
        renderUsersView(mainEl);
    }
    else if (state.activeRoute === '#/notifications') {
        setActiveTab('nav-notifications');
        titleEl.textContent = "Bandeja de Notificaciones";
        renderNotificationsView(mainEl);
    }
    else if (state.activeRoute === '#/account') {
        setActiveTab('nav-account');
        titleEl.textContent = "Mi Cuenta";
        renderAccountView(mainEl);
    }
    else if (state.activeRoute === '#/settings') {
        setActiveTab('nav-settings');
        titleEl.textContent = "Configuración del Sistema";
        if (typeof renderSettings === 'function') {
            renderSettings(mainEl);
        }
    }
    else {
        mainEl.innerHTML = `<div class="p-8 text-center text-red-500 font-bold">Ruta no encontrada.</div>`;
    }

    if (window.lucide) {
        window.lucide.createIcons();
    }
}

async function initApp() {
    const savedViewMode = localStorage.getItem('itma2_substances_view_mode');
    if (savedViewMode) {
        state.substancesViewMode = savedViewMode;
    } else {
        state.substancesViewMode = (typeof window !== 'undefined' && window.innerWidth <= 768) ? 'grid' : 'list';
    }
    await checkSessionStatus();

    // Si el usuario ya está autenticado o ya tiene un inventario fijado, marcar como seleccionado
    if (state.isLoggedIn || localStorage.getItem('inventory_id')) {
        localStorage.setItem('inventory_selected', 'true');
    }

    // Solo abrir selector de espacio si es la primera visita y no hay sesión ni espacio guardado
    if (!localStorage.getItem('inventory_selected') && !localStorage.getItem('inventory_id') && !state.isLoggedIn) {
        if (typeof openSpaceSelectModal === 'function') {
            openSpaceSelectModal();
        }
    }
}

window.openImageLightbox = function(imgSrc, title = 'Vista Previa de Foto / Evidencia') {
    let lightbox = document.getElementById('global-image-lightbox');
    if (!lightbox) {
        lightbox = document.createElement('div');
        lightbox.id = 'global-image-lightbox';
        lightbox.className = 'fixed inset-0 bg-slate-950/85 backdrop-blur-md z-50 flex items-center justify-center p-4 transition-all duration-300 opacity-0 pointer-events-none no-print';
        lightbox.innerHTML = `
            <div class="bg-slate-900 border border-slate-700/80 rounded-3xl p-6 max-w-3xl w-full shadow-2xl relative flex flex-col items-center space-y-4 animate-fade-in text-white">
                <div class="w-full flex justify-between items-center border-b border-slate-800 pb-3">
                    <h3 id="lightbox-title" class="font-extrabold text-sm text-slate-100 flex items-center gap-2">
                        <i data-lucide="image" class="w-4 h-4 text-emerald-400"></i>
                        <span>${title}</span>
                    </h3>
                    <button onclick="closeImageLightbox()" class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition font-bold text-lg">&times;</button>
                </div>
                <div class="w-full max-h-[75vh] flex items-center justify-center overflow-hidden rounded-2xl bg-black/50 border border-slate-800 p-2">
                    <img id="lightbox-img" src="${imgSrc}" class="max-h-[70vh] max-w-full object-contain rounded-xl shadow-lg" />
                </div>
                <div class="w-full flex justify-between items-center text-xs text-slate-400">
                    <span class="italic">Haz clic fuera o presiona ESC para cerrar</span>
                    <a id="lightbox-download-link" href="${imgSrc}" download target="_blank" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 hover:bg-emerald-500/30 transition flex items-center gap-1.5 font-bold">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i> Descargar Imagen
                    </a>
                </div>
            </div>
        `;
        document.body.appendChild(lightbox);
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) closeImageLightbox();
        });
    } else {
        const img = document.getElementById('lightbox-img');
        const titleEl = document.getElementById('lightbox-title')?.querySelector('span');
        const link = document.getElementById('lightbox-download-link');
        if (img) img.src = imgSrc;
        if (titleEl) titleEl.textContent = title;
        if (link) link.href = imgSrc;
    }
    lightbox.classList.remove('opacity-0', 'pointer-events-none');
    if (window.lucide) window.lucide.createIcons();
};

window.closeImageLightbox = function() {
    const lightbox = document.getElementById('global-image-lightbox');
    if (lightbox) {
        lightbox.classList.add('opacity-0', 'pointer-events-none');
    }
};

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeImageLightbox();
});

// ── Sincronización Automática en Tiempo Real para la Web ───────────
let _lastSyncState = { pending_count: -1, total_max_id: -1, last_pending_id: -1, loans_pending_count: -1, last_loan_id: -1, last_loan_activity: '', last_loan_status: '', total_notifications_count: -1 };
let _latestSyncData = null;

function initRealtimeSync() {
    setInterval(async () => {
        try {
            const res = await originalFetch('/api/sync/status').then(r => r.json());
            if (res.status === 'success') {
                _latestSyncData = res;
                const { 
                    pending_count, 
                    total_max_id, 
                    last_pending_id, 
                    loans_pending_count, 
                    global_loans_pending_count,
                    devices_pending_count = 0,
                    total_notifications_count = 0,
                    counts_by_lab = {},
                    last_loan_id, 
                    latest_loan_info,
                    global_latest_loan_info 
                } = res;

                const effectiveLoansPending = global_loans_pending_count !== undefined ? global_loans_pending_count : loans_pending_count;
                const effectiveTotalBadges = total_notifications_count !== undefined ? total_notifications_count : (pending_count + effectiveLoansPending + devices_pending_count);
                const effectiveLatestLoan = global_latest_loan_info || latest_loan_info;
                
                // Actualizar insignias de préstamos en el menú lateral
                const loansDot = document.getElementById('loans-badge-dot');
                const loansBadge = document.getElementById('loans-badge-count');
                if (loansDot && loansBadge) {
                    if (effectiveLoansPending > 0) {
                        loansDot.classList.remove('hidden');
                        loansBadge.classList.remove('hidden');
                        loansBadge.textContent = effectiveLoansPending > 9 ? '9+' : effectiveLoansPending;
                    } else {
                        loansDot.classList.add('hidden');
                        loansBadge.classList.add('hidden');
                    }
                }

                // Actualizar insignia superior del header y de la barra lateral
                const headerBadge = document.getElementById('header-notification-badge');
                const headerDropdownBadge = document.getElementById('header-dropdown-badge');
                const badgeDesktop = document.getElementById('nav-notification-badge');
                const badgeMobile = document.getElementById('mobile-notification-badge');

                const badgeText = effectiveTotalBadges > 99 ? '99+' : effectiveTotalBadges;
                const isBadgeVisible = effectiveTotalBadges > 0;

                if (headerBadge) {
                    headerBadge.textContent = badgeText;
                    headerBadge.classList.toggle('hidden', !isBadgeVisible);
                }
                if (headerDropdownBadge) {
                    headerDropdownBadge.textContent = `${effectiveTotalBadges} pendiente${effectiveTotalBadges === 1 ? '' : 's'}`;
                }
                if (badgeDesktop) {
                    badgeDesktop.textContent = badgeText;
                    badgeDesktop.classList.toggle('hidden', !isBadgeVisible);
                }
                if (badgeMobile) {
                    badgeMobile.textContent = badgeText;
                    badgeMobile.classList.toggle('hidden', !isBadgeVisible);
                }
                const mobNavBadge = document.getElementById('mob-nav-notif-badge');
                if (mobNavBadge) {
                    mobNavBadge.textContent = badgeText;
                    mobNavBadge.classList.toggle('hidden', !isBadgeVisible);
                }

                // Actualizar contadores del menú rápido de la cabecera
                const chemStat = document.getElementById('hdr-stat-chem');
                const sisStat = document.getElementById('hdr-stat-sis');
                const ofcStat = document.getElementById('hdr-stat-ofc');
                if (chemStat) chemStat.textContent = counts_by_lab?.inventario?.pending || 0;
                if (sisStat) sisStat.textContent = counts_by_lab?.sistemas?.pending || 0;
                if (ofcStat) ofcStat.textContent = counts_by_lab?.oficina?.pending || 0;

                if (_lastSyncState.pending_count === -1) {
                    _lastSyncState = { 
                        pending_count, 
                        total_max_id, 
                        last_pending_id, 
                        loans_pending_count: effectiveLoansPending, 
                        last_loan_id,
                        last_loan_activity: effectiveLatestLoan?.last_activity || '',
                        last_loan_status: effectiveLatestLoan?.status || '',
                        total_notifications_count: effectiveTotalBadges
                    };
                    return;
                }

                const hasNewRequest = last_pending_id > (_lastSyncState.last_pending_id || 0);
                const hasInventoryChange = total_max_id !== _lastSyncState.total_max_id;
                const hasLoanChange = (effectiveLoansPending !== _lastSyncState.loans_pending_count) || 
                                      (last_loan_id && last_loan_id > (_lastSyncState.last_loan_id || 0)) ||
                                      (effectiveLatestLoan && (
                                          effectiveLatestLoan.last_activity !== _lastSyncState.last_loan_activity ||
                                          effectiveLatestLoan.status !== _lastSyncState.last_loan_status
                                      ));

                if (hasNewRequest || hasInventoryChange || hasLoanChange) {
                    _lastSyncState = { 
                        pending_count, 
                        total_max_id, 
                        last_pending_id, 
                        loans_pending_count: effectiveLoansPending, 
                        last_loan_id,
                        last_loan_activity: effectiveLatestLoan?.last_activity || '',
                        last_loan_status: effectiveLatestLoan?.status || '',
                        total_notifications_count: effectiveTotalBadges
                    };

                    if (typeof showToast === 'function') {
                        if (hasLoanChange && effectiveLatestLoan) {
                            const st = effectiveLatestLoan.status;
                            const labTag = effectiveLatestLoan.inventory_name ? `[${effectiveLatestLoan.inventory_name}] ` : '';
                            if (st === 'Pendiente Aprobación Admin') showToast(`⏳ ${labTag}Solicitud de préstamo: ${effectiveLatestLoan.item_name}`, 'info');
                            else if (st === 'Prestado') showToast(`🟢 ${labTag}Préstamo aprobado: ${effectiveLatestLoan.item_name}`, 'success');
                            else if (st === 'Pendiente Verificación Admin') showToast(`📷 ${labTag}Evidencia de devolución enviada: ${effectiveLatestLoan.item_name}`, 'info');
                            else if (st === 'Devuelto') showToast(`✅ ${labTag}Devolución concluida: ${effectiveLatestLoan.item_name}`, 'success');
                            else if (st === 'Requiere Atención') showToast(`⚠️ ${labTag}Devolución con observación: ${effectiveLatestLoan.item_name}`, 'warning');
                            else if (st === 'Rechazado') showToast(`✕ ${labTag}Solicitud rechazada: ${effectiveLatestLoan.item_name}`, 'error');
                            else if (st === 'Control Mayor') showToast(`🏛️ ${labTag}Concluido bajo Control Mayor: ${effectiveLatestLoan.item_name}`, 'info');
                            else showToast(`🤝 ${labTag}Actualización en Préstamos`, 'info');
                        } else if (hasNewRequest) {
                            showToast('🔔 Nueva solicitud de cambio registrada en inventario', 'info');
                        } else {
                            showToast('🔄 Cambios aplicados en el inventario', 'info');
                        }
                    }

                    // Si el dropdown rápido está abierto, refrescar su lista
                    const dd = document.getElementById('header-notifications-dropdown');
                    if (dd && !dd.classList.contains('hidden')) {
                        window.populateNotificationsDropdown();
                    }

                    // Actualización automática de vistas en la web
                    if (state.activeRoute === '#/loans' && typeof window.loadLoansData === 'function') {
                        window.loadLoansData();
                    } else if (state.activeRoute === '#/notifications' && typeof window.fetchAndRenderNotifications === 'function') {
                        window.fetchAndRenderNotifications();
                    } else if (!state.activeRoute || state.activeRoute === '#' || state.activeRoute === '#/' || state.activeRoute === '#/home') {
                        const mainEl = document.getElementById('main-content');
                        if (mainEl && typeof renderHomeView === 'function') renderHomeView(mainEl);
                    } else if (state.activeRoute.includes('#/substances') || state.activeRoute.includes('#/chemical-materials') || state.activeRoute.includes('#/didactic-materials') || state.activeRoute.includes('#/cards') || state.activeRoute.includes('#/table')) {
                        const activeInput = document.activeElement;
                        const isTyping = activeInput && (activeInput.tagName === 'INPUT' || activeInput.tagName === 'TEXTAREA');
                        if (!isTyping && typeof router === 'function') {
                            router();
                        }
                    }
                }
            }
        } catch (e) {}
    }, 2000);
}

window.populateNotificationsDropdown = async function() {
    const listEl = document.getElementById('header-dropdown-list');
    if (!listEl) return;

    try {
        const items = [];

        // 1. Obtener préstamos pendientes globales (si es admin) o locales
        try {
            const loansRes = await originalFetch('/api/loans/global').then(r => r.json());
            if (loansRes.status === 'success' && Array.isArray(loansRes.data)) {
                loansRes.data
                    .filter(l => l.status === 'Pendiente Aprobación Admin' || l.status === 'Pendiente Verificación Admin' || l.status === 'Requiere Atención')
                    .slice(0, 4)
                    .forEach(l => {
                        items.push({
                            type: 'loan',
                            title: l.item_name,
                            sub: `${l.borrower_name || 'Sin responsable'} | ${l.inventory_short_name || 'Lab'}`,
                            status: l.status,
                            date: l.loan_date || l.created_at,
                            lab: l.inventory_short_name || 'Lab',
                            color: l.inventory_color || '#3b82f6',
                            labId: l.inventory_id
                        });
                    });
            }
        } catch (e) {}

        // 2. Obtener solicitudes de inventario pendientes
        try {
            const reqRes = await originalFetch('/api/change-requests').then(r => r.json());
            if (reqRes.status === 'success' && Array.isArray(reqRes.data)) {
                reqRes.data
                    .filter(r => r.status === 'PENDIENTE')
                    .slice(0, 3)
                    .forEach(r => {
                        items.push({
                            type: 'request',
                            title: `${r.action} de ${r.type}`,
                            sub: r.target_name || `ID ${r.target_id}`,
                            status: 'Pendiente Aprobación',
                            date: r.created_at,
                            lab: 'Inventario',
                            color: '#10b981'
                        });
                    });
            }
        } catch (e) {}

        if (items.length === 0) {
            listEl.innerHTML = `
                <div class="py-6 text-center text-slate-400 text-xs">
                    <i data-lucide="check-circle" class="w-8 h-8 text-emerald-400/80 mx-auto mb-2"></i>
                    <p class="font-extrabold text-white">¡Todo al día!</p>
                    <p class="text-3xs text-slate-400 mt-0.5">No hay solicitudes ni préstamos pendientes.</p>
                </div>
            `;
        } else {
            listEl.innerHTML = items.map(it => {
                let badgeClass = 'bg-amber-500/15 text-amber-300 border-amber-500/30';
                let iconName = 'handshake';
                if (it.status === 'Pendiente Verificación Admin') {
                    badgeClass = 'bg-sky-500/15 text-sky-300 border-sky-500/30';
                    iconName = 'camera';
                } else if (it.status === 'Requiere Atención') {
                    badgeClass = 'bg-rose-500/15 text-rose-300 border-rose-500/30';
                    iconName = 'alert-triangle';
                } else if (it.type === 'request') {
                    badgeClass = 'bg-teal-500/15 text-teal-300 border-teal-500/30';
                    iconName = 'file-edit';
                }

                return `
                    <a href="#/notifications" onclick="closeNotificationsDropdown()" class="block p-2.5 rounded-xl bg-white/5 hover:bg-white/10 transition border border-white/5 cursor-pointer">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 truncate">
                                <span class="px-1.5 py-0.5 rounded text-3xs font-black uppercase tracking-wider text-slate-950" style="background-color: ${it.color || '#22d3ee'}">
                                    ${escHtml(it.lab)}
                                </span>
                                <span class="text-xs font-black text-white truncate">${escHtml(it.title)}</span>
                            </div>
                            <span class="text-3xs font-bold px-2 py-0.5 rounded-full border shrink-0 ${badgeClass}">
                                ${escHtml(it.status)}
                            </span>
                        </div>
                        <div class="flex items-center justify-between mt-1 text-3xs text-slate-400 font-medium">
                            <span class="truncate">${escHtml(it.sub)}</span>
                            <span class="shrink-0 font-mono">${it.date ? it.date.slice(0, 16).replace('T', ' ') : ''}</span>
                        </div>
                    </a>
                `;
            }).join('');
        }

        if (window.lucide) window.lucide.createIcons();
    } catch (err) {
        listEl.innerHTML = `<div class="py-4 text-center text-rose-400 text-xs">Error al cargar notificaciones</div>`;
    }
};

// ── Motor Ambiental Ultra-Optimizado (Orbes Multicolor Fluidos + Estrellas 60FPS) ───────────
let _ambientLoopRunning = false;
let _ambientAnimationId = null;

window.toggleAmbientBackground = function(enable) {
    localStorage.setItem('ambient_bg_enabled', enable ? 'true' : 'false');
    const canvas = document.getElementById('ambient-bg-canvas');
    if (!canvas) return;

    if (!enable) {
        if (_ambientAnimationId) {
            cancelAnimationFrame(_ambientAnimationId);
            _ambientAnimationId = null;
        }
        _ambientLoopRunning = false;
        const ctx = canvas.getContext('2d');
        if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
        canvas.style.display = 'none';
    } else {
        canvas.style.display = 'block';
        if (!_ambientLoopRunning) {
            initAmbientBackground();
        }
    }
};

function initAmbientBackground() {
    const canvas = document.getElementById('ambient-bg-canvas');
    if (canvas) {
        canvas.style.display = 'none';
    }
    _ambientLoopRunning = false;
    return;
}

window.addEventListener('hashchange', router);
window.addEventListener('DOMContentLoaded', () => {
    initApp();
    initRealtimeSync();
    initAmbientBackground();
});
