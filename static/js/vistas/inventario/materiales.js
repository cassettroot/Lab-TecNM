async function renderChemicalMaterialsList(container) {
    let currentPage = 1;
    const pageSize = 24;
    let searchTimeout = null;
    let currentViewMode = localStorage.getItem('itma2_chem_view_mode') || 'table';

    const currentInv = localStorage.getItem('inventory_id') || 'inventario';
    const spaceConfigMap = {
        oficina: {
            title: 'Materiales y Bienes de Oficina',
            badge: 'Inventario de Oficina',
            subtitle: 'Control de mobiliario, equipos de oficina, insumos y bienes patrimoniales',
            icon: 'briefcase',
            accentText: 'text-amber-400',
            accentBg: 'bg-amber-500/15 border-amber-500/30',
            iconBox: 'bg-amber-600 text-white',
            emptyText: 'No se encontraron bienes de oficina con los filtros aplicados.',
            loadingText: 'Cargando bienes y materiales de oficina...'
        },
        sistemas: {
            title: 'Materiales y Equipos de Sistemas',
            badge: 'Laboratorio de Sistemas',
            subtitle: 'Control de equipos de cómputo, hardware, periféricos, redes y mobiliario',
            icon: 'monitor',
            accentText: 'text-blue-400',
            accentBg: 'bg-blue-500/15 border-blue-500/30',
            iconBox: 'bg-blue-600 text-white',
            emptyText: 'No se encontraron equipos o materiales de sistemas con los filtros aplicados.',
            loadingText: 'Cargando equipos y materiales de sistemas...'
        },
        inventario: {
            title: 'Materiales Químicos',
            badge: 'Laboratorio de Química',
            subtitle: 'Control de utensilios, recipientes, cristalería y materiales de laboratorio',
            icon: 'flask-conical',
            accentText: 'text-teal-400',
            accentBg: 'bg-teal-500/15 border-teal-500/30',
            iconBox: 'bg-teal-600 text-white',
            emptyText: 'No se encontraron materiales químicos con los filtros aplicados.',
            loadingText: 'Cargando materiales químicos...'
        }
    };
    const meta = spaceConfigMap[currentInv] || spaceConfigMap.inventario;

    const safeEsc = (v) => {
        if (typeof escHtml === 'function') return escHtml(v);
        return String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    };

    const getStatusBadge = (rawStatus) => {
        const label = safeEsc(rawStatus || 'Buenas Condiciones');
        const st = (rawStatus || '').toLowerCase();
        if (st.includes('dañ') || st.includes('roto') || st.includes('inoperativo') || st.includes('mal')) {
            return `<span class="status-badge-danger whitespace-nowrap shrink-0"><span class="status-dot-danger"></span>${label}</span>`;
        }
        if (st.includes('regular') || st.includes('mantenimiento') || st.includes('atención')) {
            return `<span class="status-badge-warn whitespace-nowrap shrink-0"><span class="status-dot-warn"></span>${label}</span>`;
        }
        return `<span class="status-badge-good whitespace-nowrap shrink-0"><span class="status-dot-good"></span>${label}</span>`;
    };

    container.innerHTML = `
        <div class="space-y-5 animate-fade-in">
            <!-- Encabezado Técnico Limpio Adaptado al Espacio -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 glass-card p-4 sm:p-5">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-11 h-11 rounded-lg ${meta.iconBox} flex items-center justify-center shrink-0">
                        <i data-lucide="${meta.icon}" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-lg sm:text-2xl font-black tracking-tight">${meta.title}</h1>
                            <span class="text-3xs font-black uppercase tracking-widest border px-2.5 py-0.5 rounded-md ${meta.accentBg} ${meta.accentText}">${meta.badge}</span>
                        </div>
                        <p class="text-xs font-medium mt-0.5 text-slate-400">${meta.subtitle}</p>
                    </div>
                </div>

                <!-- Tarjetas Métricas Tabulares -->
                <div class="grid grid-cols-3 gap-2 sm:gap-2.5 w-full lg:w-auto shrink-0">
                    <div class="glass-metric px-2 sm:px-4 py-2.5 text-center min-w-0 overflow-hidden">
                        <span class="text-[9px] sm:text-3xs font-black text-slate-400 uppercase tracking-tight sm:tracking-wider truncate block">Total Items</span>
                        <span id="stat-total-chem" class="text-lg font-black tabular-nums ${meta.accentText}">...</span>
                    </div>
                    <div class="glass-metric px-2 sm:px-4 py-2.5 text-center min-w-0 overflow-hidden">
                        <span class="text-[9px] sm:text-3xs font-black text-slate-400 uppercase tracking-tight sm:tracking-wider truncate block">Óptimo Estado</span>
                        <span id="stat-good-chem" class="text-lg font-black tabular-nums text-emerald-400">...</span>
                    </div>
                    <div class="glass-metric px-2 sm:px-4 py-2.5 text-center min-w-0 overflow-hidden">
                        <span class="text-[9px] sm:text-3xs font-black text-slate-400 uppercase tracking-tight sm:tracking-wider truncate block">Mantenimiento</span>
                        <span id="stat-bad-chem" class="text-lg font-black tabular-nums text-rose-400">...</span>
                    </div>
                </div>
            </div>

            <!-- Barra de Filtros, Búsqueda y Acciones -->
            <div class="no-print flex flex-col xl:flex-row gap-3 items-stretch xl:items-center justify-between glass-toolbar p-3.5">
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <div class="relative w-full sm:w-72 md:w-80">
                        <input id="search-materials" type="text" placeholder="Buscar por ID, nombre, inventario, serie, SEP..." class="w-full glass-input pl-9 pr-4 py-2 text-xs sm:text-sm font-medium">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    </div>
                    <select id="filter-status" class="glass-input flex-1 min-w-[135px] sm:flex-initial px-3 py-2 text-xs sm:text-sm font-semibold cursor-pointer">
                        <option value="">Todos los estados</option>
                        <option value="Buenas Condiciones">Buenas Condiciones</option>
                        <option value="Nuevo">Nuevo</option>
                        <option value="Excelente">Excelente</option>
                        <option value="Bueno">Bueno</option>
                        <option value="Dañado">Dañado</option>
                        <option value="Roto">Roto / Incompleto</option>
                    </select>
                    <select id="sort-materials" class="glass-input flex-1 min-w-[135px] sm:flex-initial px-3 py-2 text-xs sm:text-sm font-semibold cursor-pointer">
                        <option value="id_desc" selected>Más Recientes Primero</option>
                        <option value="id_asc">ID (Menor a Mayor)</option>
                        <option value="name_asc">Nombre (A - Z)</option>
                        <option value="name_desc">Nombre (Z - A)</option>
                        <option value="inventory_asc">No. Inventario</option>
                        <option value="serial_asc">No. Serie</option>
                        <option value="sep_asc">No. SEP</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 justify-between sm:justify-end flex-wrap w-full xl:w-auto">
                    <div class="flex items-center glass-pill p-1 shrink-0">
                        <button id="view-btn-table" class="p-1.5 rounded-md bg-brand-600 text-white transition cursor-pointer" title="Vista de Tabla">
                            <i data-lucide="list" class="w-4 h-4"></i>
                        </button>
                        <button id="view-btn-grid" class="p-1.5 rounded-md text-slate-400 transition cursor-pointer" title="Vista de Tarjetas (Grid)">
                            <i data-lucide="layout-grid" class="w-4 h-4"></i>
                        </button>
                    </div>

                    ${(state.isLoggedIn && state.userRole === 'admin') ? `
                    <button onclick="openQRBatchModal('chemical_materials')" class="glass-btn font-bold px-3 py-2 text-xs flex items-center gap-1.5 transition shrink-0 cursor-pointer" title="Imprimir / Descargar Códigos QR">
                        <i data-lucide="qr-code" class="w-3.5 h-3.5 text-amber-400"></i>
                        <span>QR</span>
                    </button>
                    <button onclick="exportTableToExcel('chemical_materials')" class="glass-btn font-bold px-3 py-2 text-xs flex items-center gap-1.5 transition shrink-0 cursor-pointer" title="Exportar a Excel">
                        <i data-lucide="download" class="w-3.5 h-3.5 text-teal-400"></i>
                        <span>Excel</span>
                    </button>
                    ` : ''}
                    ${(state.isLoggedIn && state.userActive === 1 && (state.userRole === 'admin' || state.userRole === 'jefe' || state.userRole === 'responsable')) ? `
                    <button onclick="openAddModal('chemical_materials')" class="bg-brand-600 hover:bg-brand-700 font-bold px-3.5 py-2 rounded-lg text-xs text-white flex items-center gap-1.5 transition shrink-0 cursor-pointer">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Registrar</span>
                    </button>
                    ` : ''}
                </div>
            </div>

            <!-- Vista 1: Tabla Técnica -->
            <div id="materials-container-table" class="glass-table-container">
                <div class="w-full overflow-x-auto">
                    <table class="glass-table w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr>
                                <th class="py-3.5 px-3 text-center w-24">ID / Folio</th>
                                <th class="py-3.5 px-4">Descripción</th>
                                <th class="py-3.5 px-3">Números de Control</th>
                                <th class="py-3.5 px-3">Ubicación y Estado</th>
                                <th class="py-3.5 px-3 no-print text-center w-28">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="materials-table-body" class="divide-y divide-white/5 font-medium">
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-400 font-bold">${meta.loadingText}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Vista 2: Grid de Tarjetas Limpias -->
            <div id="materials-container-grid" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-5"></div>

            <!-- Barra de Paginación -->
            <div id="materials-pagination-bar" class="p-3.5 glass-toolbar flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-300 font-semibold no-print">
                <div id="materials-pagination-info">Mostrando 0 registros</div>
                <div class="flex items-center gap-2">
                    <button id="btn-prev-page" class="px-3 py-1.5 glass-btn disabled:opacity-40 disabled:cursor-not-allowed font-bold transition cursor-pointer">
                        ◀ Anterior
                    </button>
                    <span id="materials-page-indicator" class="font-extrabold px-2 tabular-nums">Página 1</span>
                    <button id="btn-next-page" class="px-3 py-1.5 glass-btn disabled:opacity-40 disabled:cursor-not-allowed font-bold transition cursor-pointer">
                        Siguiente ▶
                    </button>
                </div>
            </div>
        </div>
    `;

    if (window.lucide) window.lucide.createIcons();

    const tableBtn = document.getElementById('view-btn-table');
    const gridBtn = document.getElementById('view-btn-grid');
    const tableContainer = document.getElementById('materials-container-table');
    const gridContainer = document.getElementById('materials-container-grid');

    const applyViewButtons = (mode) => {
        if (mode === 'grid') {
            gridBtn.className = 'p-1.5 rounded-md bg-brand-600 text-white transition cursor-pointer';
            tableBtn.className = 'p-1.5 rounded-md text-slate-400 transition cursor-pointer';
            gridContainer.classList.remove('hidden');
            tableContainer.classList.add('hidden');
        } else {
            tableBtn.className = 'p-1.5 rounded-md bg-brand-600 text-white transition cursor-pointer';
            gridBtn.className = 'p-1.5 rounded-md text-slate-400 transition cursor-pointer';
            tableContainer.classList.remove('hidden');
            gridContainer.classList.add('hidden');
        }
    };

    applyViewButtons(currentViewMode);

    const setViewMode = (mode) => {
        currentViewMode = mode;
        localStorage.setItem('itma2_chem_view_mode', mode);
        applyViewButtons(mode);
        fetchAndRender();
    };

    tableBtn.addEventListener('click', () => setViewMode('table'));
    gridBtn.addEventListener('click', () => setViewMode('grid'));

    const fetchAndRender = async () => {
        const body = document.getElementById('materials-table-body');
        const gridBody = document.getElementById('materials-container-grid');
        if (!body) return;

        try {
            const search = document.getElementById('search-materials').value;
            const status = document.getElementById('filter-status').value;

            const url = new URL('/api/chemical-materials', window.location.origin);
            if (search) url.searchParams.append('search', search);
            if (status) url.searchParams.append('status', status);

            const res = await fetch(url).then(r => r.json());
            const materialsList = res.data || [];

            const totalCount = materialsList.length;
            const goodCount = materialsList.filter(m => {
                const st = (m.status || '').toLowerCase();
                return st.includes('buena') || st.includes('excelente') || st.includes('nuevo') || st.includes('bueno') || st === '';
            }).length;
            const badCount = totalCount - goodCount;

            document.getElementById('stat-total-chem').textContent = totalCount;
            document.getElementById('stat-good-chem').textContent = goodCount;
            document.getElementById('stat-bad-chem').textContent = badCount;

            const sortBy = document.getElementById('sort-materials').value;
            materialsList.sort((a, b) => {
                if (sortBy === 'id_desc') return b.id - a.id;
                if (sortBy === 'id_asc') return a.id - b.id;
                if (sortBy === 'name_asc') return (a.name || '').localeCompare(b.name || '', 'es', { sensitivity: 'base' });
                if (sortBy === 'name_desc') return (b.name || '').localeCompare(a.name || '', 'es', { sensitivity: 'base' });
                if (sortBy === 'inventory_asc') return (a.inventory_number || '').localeCompare(b.inventory_number || '', 'es');
                if (sortBy === 'serial_asc') return (a.serial_number || '').localeCompare(b.serial_number || '', 'es');
                if (sortBy === 'sep_asc') return (a.no_sep || '').localeCompare(b.no_sep || '', 'es');
                return b.id - a.id;
            });

            state.chemMaterials = materialsList;
            const totalItems = state.chemMaterials.length;

            if (totalItems === 0) {
                body.innerHTML = `<tr><td colspan="5" class="py-12 text-center text-slate-400 font-bold">${meta.emptyText}</td></tr>`;
                gridBody.innerHTML = `<div class="col-span-full py-12 text-center text-slate-400 font-bold glass-card">${meta.emptyText}</div>`;
                document.getElementById('materials-pagination-info').textContent = 'Mostrando 0 de 0 registros';
                document.getElementById('materials-page-indicator').textContent = 'Página 0 de 0';
                document.getElementById('btn-prev-page').disabled = true;
                document.getElementById('btn-next-page').disabled = true;
                return;
            }

            const totalPages = Math.ceil(totalItems / pageSize);
            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            const startIndex = (currentPage - 1) * pageSize;
            const endIndex = Math.min(startIndex + pageSize, totalItems);
            const pageSlice = state.chemMaterials.slice(startIndex, endIndex);

            document.getElementById('materials-pagination-info').textContent = `Mostrando ${startIndex + 1}–${endIndex} de ${totalItems} registros`;
            document.getElementById('materials-page-indicator').textContent = `Página ${currentPage} de ${totalPages}`;
            document.getElementById('btn-prev-page').disabled = currentPage === 1;
            document.getElementById('btn-next-page').disabled = currentPage === totalPages;

            const canEdit = state.isLoggedIn && state.userActive === 1 && (state.userRole === 'admin' || state.userRole === 'jefe' || state.userRole === 'responsable');

            // Renderizado Tabla
            body.innerHTML = pageSlice.map(m => {
                const statusBadge = getStatusBadge(m.status);
                const noSep = m.no_sep && m.no_sep !== 'SIN NUMERO DE SEP' ? m.no_sep : null;
                const noSerie = m.serial_number && m.serial_number !== 'SIN NUMERO DE SERIE' ? m.serial_number : null;

                return `
                    <tr class="transition">
                        <td class="py-3.5 px-3 text-center align-middle">
                            <span class="font-mono font-black ${meta.accentText} text-xs px-2.5 py-1 glass-pill inline-block">#${m.id}</span>
                            ${m.original_id ? `<span class="text-3xs font-mono font-bold text-amber-400 bg-amber-500/15 border border-amber-500/30 px-2 py-0.5 rounded-md block mt-1 max-w-[88px] mx-auto truncate" title="ID Excel">Excel #${safeEsc(m.original_id)}</span>` : ''}
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg item-spec-box flex items-center justify-center overflow-hidden shrink-0">
                                    ${m.image_path ? `<img src="${safeEsc(m.image_path)}" class="w-full h-full object-cover" loading="lazy">` : `<i data-lucide="${meta.icon}" class="w-4 h-4 ${meta.accentText}"></i>`}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <a href="#/chemical-materials/${m.id}" class="text-xs sm:text-sm font-bold hover:text-brand-500 transition block truncate leading-tight">${safeEsc(m.name)}</a>
                                    <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                        ${m.capacity ? `<span class="text-3xs font-mono bg-sky-500/15 text-sky-400 border border-sky-500/30 px-2 py-0.5 rounded font-bold">${safeEsc(m.capacity)}</span>` : ''}
                                        ${m.category ? `<span class="text-3xs font-semibold text-slate-400">${safeEsc(m.category)}</span>` : ''}
                                        ${m.barcode ? `<span class="text-3xs font-mono bg-teal-500/15 text-teal-400 border border-teal-500/30 px-2 py-0.5 rounded font-bold">${safeEsc(m.barcode)}</span>` : ''}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-3">
                            <div class="flex flex-col gap-0.5 max-w-[220px]">
                                <span class="text-3xs font-mono font-bold truncate" title="${safeEsc(m.inventory_number || '')}">INV: ${safeEsc(m.inventory_number || '—')}</span>
                                ${noSep ? `<span class="text-3xs font-mono font-bold text-emerald-400 truncate" title="${safeEsc(noSep)}">SEP: ${safeEsc(noSep)}</span>` : ''}
                                ${noSerie ? `<span class="text-3xs font-mono font-bold text-sky-400 truncate" title="${safeEsc(noSerie)}">SERIE: ${safeEsc(noSerie)}</span>` : ''}
                            </div>
                        </td>
                        <td class="py-3.5 px-3">
                            <span class="flex items-center gap-1 text-xs font-semibold text-slate-400 truncate max-w-[190px]" title="${safeEsc(m.location || 'Sin asignar')}">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 shrink-0 ${meta.accentText}"></i>
                                <span class="truncate">${safeEsc(m.location || 'Sin asignar')}</span>
                            </span>
                            <div class="mt-1.5">${statusBadge}</div>
                        </td>
                        <td class="py-3.5 px-3 no-print text-center align-middle">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="#/chemical-materials/${m.id}" class="p-2 item-card-action cursor-pointer" title="Ver ficha detallada">
                                    <i data-lucide="eye" class="w-3.5 h-3.5 ${meta.accentText}"></i>
                                </a>
                                ${canEdit ? `
                                <button onclick="openEditModal('chemical_materials', ${m.id})" class="p-2 item-card-action cursor-pointer" title="Editar">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5 text-sky-400"></i>
                                </button>
                                <button onclick="deleteItem('chemical_materials', ${m.id})" class="p-2 rounded-md border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 transition cursor-pointer" title="Eliminar">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                                ` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            // Renderizado Grid (Tarjetas Técnicas Limpias y Espaciadas)
            gridBody.innerHTML = pageSlice.map(m => {
                const statusBadge = getStatusBadge(m.status);
                const noSep = m.no_sep && m.no_sep !== 'SIN NUMERO DE SEP' ? m.no_sep : null;
                const noSerie = m.serial_number && m.serial_number !== 'SIN NUMERO DE SERIE' ? m.serial_number : null;

                return `
                    <article class="glass-card p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-3.5 min-w-0">
                            <!-- Cabecera limpia con wrap para evitar colisiones -->
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-white/10">
                                <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                                    <span class="text-xs font-mono font-black ${meta.accentText} glass-pill px-2.5 py-0.5 shrink-0">#${m.id}</span>
                                    ${m.original_id ? `<span class="text-3xs font-mono font-bold text-amber-400 bg-amber-500/15 border border-amber-500/30 px-2 py-0.5 rounded whitespace-nowrap shrink-0">Excel #${safeEsc(m.original_id)}</span>` : ''}
                                </div>
                                ${statusBadge}
                            </div>

                            <!-- Miniatura, Nombre y Ubicación -->
                            <div class="flex items-start gap-3.5 min-w-0">
                                <div class="w-12 h-12 rounded-lg item-spec-box overflow-hidden flex items-center justify-center shrink-0">
                                    ${m.image_path ? `<img src="${safeEsc(m.image_path)}" class="w-full h-full object-cover" loading="lazy">` : `<i data-lucide="${meta.icon}" class="w-5 h-5 ${meta.accentText}"></i>`}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <a href="#/chemical-materials/${m.id}" class="text-sm font-extrabold hover:text-brand-500 transition line-clamp-2 leading-snug block" title="${safeEsc(m.name)}">${safeEsc(m.name)}</a>
                                    <p class="text-2xs font-semibold text-slate-400 mt-1.5 flex items-center gap-1 min-w-0">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 shrink-0 ${meta.accentText}"></i>
                                        <span class="truncate" title="${safeEsc(m.location || 'Sin ubicación')}">${safeEsc(m.location || 'Sin ubicación')}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Bloque técnico espaciado -->
                            <div class="item-spec-box p-3.5 rounded-xl space-y-2 text-2xs">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-slate-400 uppercase tracking-wider text-3xs">No. Inventario</span>
                                    <span class="font-mono font-bold text-xs break-all leading-snug">${safeEsc(m.inventory_number || '—')}</span>
                                </div>
                                ${noSep ? `
                                <div class="flex items-center justify-between gap-3 pt-2 border-t border-white/10">
                                    <span class="font-semibold text-slate-400 shrink-0">No. SEP</span>
                                    <span class="font-mono font-bold text-emerald-400 truncate">${safeEsc(noSep)}</span>
                                </div>
                                ` : ''}
                                ${noSerie ? `
                                <div class="flex items-center justify-between gap-3 pt-2 border-t border-white/10">
                                    <span class="font-semibold text-slate-400 shrink-0">No. Serie</span>
                                    <span class="font-mono font-bold text-sky-400 truncate">${safeEsc(noSerie)}</span>
                                </div>
                                ` : ''}
                                ${m.capacity ? `
                                <div class="flex items-center justify-between gap-3 pt-2 border-t border-white/10">
                                    <span class="font-semibold text-slate-400 shrink-0">Capacidad</span>
                                    <span class="font-mono font-bold text-sky-400 truncate">${safeEsc(m.capacity)}</span>
                                </div>
                                ` : ''}
                            </div>
                        </div>

                        <!-- Pie de Tarjeta -->
                        <div class="pt-3 border-t border-white/10 flex items-center gap-2">
                            <a href="#/chemical-materials/${m.id}" class="flex-1 item-card-action text-xs font-bold py-2 px-3 text-center flex items-center justify-center gap-1.5 cursor-pointer">
                                <i data-lucide="eye" class="w-3.5 h-3.5 ${meta.accentText}"></i>
                                <span>Ver Ficha</span>
                            </a>
                            ${canEdit ? `
                            <button onclick="openEditModal('chemical_materials', ${m.id})" class="p-2 item-card-action cursor-pointer" title="Editar">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5 text-sky-400"></i>
                            </button>
                            <button onclick="deleteItem('chemical_materials', ${m.id})" class="p-2 rounded-md border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 transition cursor-pointer" title="Eliminar">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                            ` : ''}
                        </div>
                    </article>
                `;
            }).join('');

            if (window.lucide) window.lucide.createIcons();
        } catch (err) {
            body.innerHTML = `<tr><td colspan="5" class="py-12 text-center text-rose-400 font-bold">Error al cargar datos.</td></tr>`;
        }
    };

    document.getElementById('btn-prev-page').addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            fetchAndRender();
        }
    });
    document.getElementById('btn-next-page').addEventListener('click', () => {
        currentPage++;
        fetchAndRender();
    });

    document.getElementById('search-materials').addEventListener('input', () => {
        currentPage = 1;
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(fetchAndRender, 300);
    });

    document.getElementById('sort-materials').addEventListener('change', () => {
        currentPage = 1;
        fetchAndRender();
    });

    document.getElementById('filter-status').addEventListener('change', () => {
        currentPage = 1;
        fetchAndRender();
    });

    fetchAndRender();
}
