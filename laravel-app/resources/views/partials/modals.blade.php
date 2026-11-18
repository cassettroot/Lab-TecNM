    <!-- MODAL GLOBAL DE CREAR / EDITAR -->
    <div id="item-modal" class="fixed inset-0 bg-slate-950/60 z-50 flex items-center justify-center hidden no-print">
        <div class="glass-modal rounded-xl w-full max-w-4xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh] scale-95 opacity-0 transition duration-200 transform border border-white/10" id="item-modal-content">
            <div class="px-6 py-4 bg-slate-900 border-b border-white/10 flex items-center justify-between">
                <h3 id="modal-title" class="text-lg font-bold">Registrar Elemento</h3>
                <button onclick="closeModal()" class="glass-btn p-2 rounded-lg transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto p-6" id="modal-form-container"></div>
            <div class="px-6 py-4 bg-slate-900 border-t border-white/10 flex justify-end gap-3 shrink-0">
                <button type="button" onclick="closeModal()" class="px-5 py-2 rounded-lg glass-btn font-semibold text-sm transition cursor-pointer">
                    Cancelar
                </button>
                <button type="button" id="btn-save-modal" class="px-5 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 font-semibold text-white text-sm transition flex items-center gap-2 cursor-pointer">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Guardar Registro</span>
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL DE CONSULTA -->
    <div id="consulta-modal" class="fixed inset-0 bg-slate-950/60 z-50 flex items-center justify-center hidden no-print">
        <div class="glass-modal rounded-xl w-full max-w-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh] scale-95 opacity-0 transition duration-200 transform border border-white/10" id="consulta-modal-content">
            <div class="px-6 py-4 bg-slate-900 border-b border-white/10 flex items-center justify-between">
                <h3 id="consulta-modal-title" class="text-lg font-bold">Editar Consulta</h3>
                <button onclick="closeConsultaModal()" class="glass-btn p-2 rounded-lg transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto p-6" id="consulta-modal-form-container"></div>
            <div class="px-6 py-4 bg-slate-900 border-t border-white/10 flex justify-end gap-3 shrink-0">
                <button type="button" onclick="closeConsultaModal()" class="px-5 py-2 rounded-lg glass-btn font-semibold text-sm transition cursor-pointer">
                    Cancelar
                </button>
                <button type="button" id="btn-save-consulta-modal" class="px-5 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 font-semibold text-white text-sm transition flex items-center gap-2 cursor-pointer">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Guardar Cambios</span>
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL DE CÁMARA -->
    <div id="camera-modal" class="fixed inset-0 bg-slate-950/75 z-[60] flex items-center justify-center hidden no-print">
        <div class="bg-[#111823] border border-[#1e293b] rounded-xl w-full max-w-md p-6 shadow-2xl flex flex-col items-center gap-4 text-white">
            <div class="w-full flex justify-between items-center border-b border-slate-800 pb-3">
                <h4 class="font-bold text-lg">Capturar Foto</h4>
                <button onclick="closeCameraModal()" class="text-slate-400 hover:text-white p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="relative w-full aspect-square bg-black rounded-lg overflow-hidden border border-slate-800">
                <video id="webcam-preview" autoplay playsinline class="w-full h-full object-cover"></video>
                <canvas id="webcam-canvas" class="hidden"></canvas>
            </div>
            <div class="flex gap-3 w-full">
                <button onclick="capturePhoto()" class="flex-1 py-2.5 bg-teal-600 text-white font-bold rounded-lg flex items-center justify-center gap-2 hover:bg-teal-500 transition cursor-pointer">
                    <i data-lucide="camera" class="w-5 h-5"></i>
                    <span>Tomar Foto</span>
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL PARA AGREGAR RESPONSABLE -->
    <div id="responsible-modal" class="fixed inset-0 bg-slate-950/60 z-[70] flex items-center justify-center hidden no-print">
        <div class="glass-modal rounded-xl w-full max-w-sm p-6 shadow-2xl flex flex-col gap-4 transform scale-95 opacity-0 transition duration-200 border border-white/10" id="responsible-modal-content">
            <h3 class="font-bold text-lg">Agregar Responsable</h3>
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Nombre del Responsable</label>
                <input type="text" id="new-responsible-name" placeholder="Ej. Dr. Alejandro Ruiz" class="w-full glass-input px-4 py-2 text-sm font-semibold">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeResponsibleModal()" class="px-4 py-2 glass-btn rounded-lg text-sm font-semibold transition cursor-pointer">Cancelar</button>
                <button type="button" onclick="saveNewResponsible()" class="px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white font-semibold rounded-lg text-sm transition cursor-pointer">Guardar</button>
            </div>
        </div>
    </div>

    <!-- MODAL DE CONFIRMACIÓN DE ELIMINACIÓN -->
    <div id="delete-modal" class="fixed inset-0 bg-slate-950/60 z-[75] flex items-center justify-center hidden no-print">
        <div class="glass-modal rounded-xl w-full max-w-sm p-6 shadow-2xl flex flex-col gap-4 transform scale-95 opacity-0 transition duration-200 border border-white/10" id="delete-modal-content">
            <div class="flex items-center gap-4">
                <div class="bg-rose-500/15 text-rose-400 border border-rose-500/30 p-3 rounded-lg">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-lg">Eliminar Elemento</h3>
                    <p class="text-sm text-slate-400 mt-0.5" id="delete-modal-message">¿Está seguro de eliminar este elemento?</p>
                </div>
            </div>
            <p class="text-xs text-slate-400 rounded-lg px-4 py-2.5 border border-white/10">
                <i data-lucide="info" class="w-3.5 h-3.5 inline align-text-top mr-1 text-slate-400"></i>
                Esta acción se registrará en la bitácora de auditoría.
            </p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 glass-btn rounded-lg text-sm font-semibold transition cursor-pointer">Cancelar</button>
                <button type="button" id="btn-confirm-delete" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg text-sm transition flex items-center gap-2 cursor-pointer">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                    <span>Eliminar</span>
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL DE INICIAR SESIÓN / REGISTRO -->
    <div id="auth-modal" class="fixed inset-0 bg-slate-950/60 z-[120] flex items-center justify-center hidden no-print">
        <div class="glass-modal rounded-xl w-full max-w-sm p-6 shadow-2xl flex flex-col gap-4 transform scale-95 opacity-0 transition duration-200 border border-white/10" id="auth-modal-content">
            <div class="flex border-b border-white/10 pb-2">
                <button id="tab-login" onclick="switchAuthTab('login')" class="flex-1 text-center font-bold text-sm pb-2 border-b-2 border-brand-500 text-brand-500 outline-none cursor-pointer">Iniciar Sesión</button>
                <button id="tab-register" onclick="switchAuthTab('register')" class="flex-1 text-center font-bold text-sm pb-2 border-b-2 border-transparent text-slate-400 hover:text-slate-200 outline-none cursor-pointer">Crear Cuenta</button>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Nombre de Usuario</label>
                    <input type="text" id="auth-username" placeholder="Ej. administrador" class="w-full glass-input px-4 py-2 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Contraseña</label>
                    <input type="password" id="auth-password" placeholder="••••••••" class="w-full glass-input px-4 py-2 text-sm font-semibold">
                </div>
                <div id="auth-confirm-container" class="hidden">
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Confirmar Contraseña</label>
                    <input type="password" id="auth-confirm-password" placeholder="••••••••" class="w-full glass-input px-4 py-2 text-sm font-semibold">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeAuthModal()" class="px-4 py-2 glass-btn rounded-lg text-sm font-semibold transition cursor-pointer">Cancelar</button>
                <button type="button" id="btn-auth-submit" onclick="handleAuthSubmit()" class="px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white font-semibold rounded-lg text-sm transition cursor-pointer">Ingresar</button>
            </div>
        </div>
    </div>

    <!-- MODAL SELECTOR DE ESPACIOS -->
    <div id="space-select-modal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 transition-all duration-200 hidden">
        <div class="glass-modal text-white rounded-xl w-full max-w-5xl shadow-2xl overflow-hidden flex flex-col border border-white/10 animate-fade-in max-h-[95vh]">
            <div class="space-modal-header px-8 py-5 flex flex-col md:flex-row items-center justify-between gap-4 relative shrink-0 border-b border-white/10">
                <div>
                    <h2 class="text-xl font-black tracking-tight space-modal-title">Sistema de Gestión ITMA II</h2>
                    <p class="text-xs mt-0.5 space-modal-subtitle">Selección de laboratorios y administración de usuarios</p>
                </div>

                <div class="flex items-center space-modal-tabs p-1.5 rounded-lg gap-1 border border-white/10" id="space-modal-tabs-header">
                    <button id="space-modal-tab-btn-spaces" onclick="switchSpaceModalTab('spaces')" class="px-4 py-2 text-xs font-black rounded-lg bg-teal-600 text-white flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="building" class="w-3.5 h-3.5"></i>
                        <span>🏢 Laboratorios</span>
                    </button>
                    <button id="space-modal-tab-btn-profile" onclick="switchSpaceModalTab('profile')" class="px-4 py-2 text-xs font-bold rounded-lg glass-btn text-slate-300 hover:text-white transition hidden flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="user" class="w-3.5 h-3.5"></i>
                        <span>👤 Mi Perfil</span>
                    </button>
                    <button id="space-modal-tab-btn-users" onclick="switchSpaceModalTab('users')" class="px-4 py-2 text-xs font-bold rounded-lg glass-btn text-slate-300 hover:text-white transition hidden flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                        <span>👑 Gestión de Usuarios</span>
                    </button>
                </div>

                <button id="close-space-modal-btn" onclick="closeSpaceSelectModal()" class="absolute right-4 top-4 glass-btn p-2 rounded-lg transition hidden cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="overflow-y-auto flex-1 p-6">
                <div id="space-tab-content-spaces">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div class="lg:col-span-4 glass-card p-5 rounded-xl border border-white/10 flex flex-col justify-between">
                            <div id="space-inline-login-panel">
                                <div class="flex items-center gap-2 pb-3 border-b border-white/10 mb-3">
                                    <div class="w-8 h-8 rounded-lg bg-teal-500/20 text-teal-400 border border-teal-500/30 flex items-center justify-center font-bold">
                                        <i data-lucide="lock" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-black">Acceso al Sistema</h3>
                                        <p class="text-3xs text-slate-400">Inicia sesión con tu cuenta asignada</p>
                                    </div>
                                </div>
                                <form id="space-inline-login-form" onsubmit="event.preventDefault(); handleSpaceInlineLogin();" class="space-y-3">
                                    <div>
                                        <label class="block text-3xs font-black uppercase tracking-wider mb-1 opacity-80">Nombre de Usuario</label>
                                        <input type="text" id="space-auth-username" placeholder="Ej. administrador" autocomplete="username" class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                    </div>
                                    <div>
                                        <label class="block text-3xs font-black uppercase tracking-wider mb-1 opacity-80">Contraseña</label>
                                        <input type="password" id="space-auth-password" placeholder="••••••••" autocomplete="current-password" class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                    </div>
                                    <div id="space-login-feedback" class="hidden text-2xs font-bold p-2.5 rounded-lg border"></div>
                                    <button type="submit" id="btn-space-inline-login" class="w-full bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs py-2.5 rounded-lg transition flex items-center justify-center gap-1.5 mt-2 cursor-pointer">
                                        <i data-lucide="log-in" class="w-4 h-4"></i>
                                        <span>Iniciar Sesión &rarr;</span>
                                    </button>
                                </form>
                                <div class="mt-4 pt-3 border-t border-white/10 text-3xs text-slate-400 text-center leading-tight">
                                    🎓 <b>Modo Lectura / Estudiantes:</b> No necesitas contraseña. Selecciona cualquier laboratorio a la derecha para ingresar en modo consulta.
                                </div>
                            </div>

                            <div id="space-active-user-panel" class="hidden space-y-4">
                                <div class="flex items-center gap-3 pb-3 border-b border-white/10">
                                    <div class="w-10 h-10 rounded-lg bg-teal-500/20 text-teal-400 border border-teal-500/30 flex items-center justify-center font-black text-lg">👤</div>
                                    <div>
                                        <span class="text-3xs font-black uppercase tracking-wider opacity-70">Sesión Activa</span>
                                        <h3 class="text-base font-black leading-tight" id="space-active-username">Usuario</h3>
                                    </div>
                                </div>
                                <div class="space-y-2 glass-pill p-3 rounded-lg border border-white/10 text-xs font-semibold">
                                    <div class="flex items-center justify-between">
                                        <span class="opacity-70">Rol:</span>
                                        <span class="font-black text-teal-400" id="space-active-role">Cargando...</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="opacity-70">Permisos:</span>
                                        <span class="font-bold" id="space-active-labs">Todos</span>
                                    </div>
                                </div>
                                <div class="space-y-2 pt-2">
                                    <button onclick="switchSpaceModalTab('profile')" class="w-full glass-btn font-extrabold text-xs py-2.5 rounded-lg transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        <i data-lucide="user" class="w-4 h-4 text-teal-400"></i>
                                        <span>Configurar Mi Cuenta</span>
                                    </button>
                                    <button onclick="handleLogout()" class="w-full glass-btn text-rose-400 hover:text-rose-300 font-extrabold text-xs py-2.5 rounded-lg transition flex items-center justify-center gap-1.5 hover:border-rose-500/40 cursor-pointer">
                                        <i data-lucide="log-out" class="w-4 h-4"></i>
                                        <span>Cerrar Sesión</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-8 flex flex-col gap-4">
                            <div class="glass-card border border-teal-500/30 rounded-xl p-3 text-xs text-teal-300 flex items-center gap-2">
                                <i data-lucide="info" class="w-4 h-4 text-teal-400 shrink-0"></i>
                                <span>Los laboratorios mostrados dependen de los permisos asignados a tu usuario.</span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="space-cards-container">
                                <div id="space-card-inventario" onclick="selectSpace('inventario')" class="group glass-card rounded-xl p-5 border border-white/10 hover:border-teal-400/60 transition-all cursor-pointer flex flex-col justify-between">
                                    <div>
                                        <div class="w-11 h-11 rounded-lg bg-teal-500/15 text-teal-400 border border-teal-500/30 flex items-center justify-center mb-3 group-hover:bg-teal-600 group-hover:text-white transition">
                                            <i data-lucide="flask-conical" class="w-5 h-5"></i>
                                        </div>
                                        <h3 class="text-base font-black group-hover:text-teal-400 transition">Laboratorio de Química</h3>
                                        <p class="text-xs text-slate-400 mt-1.5 leading-relaxed font-medium">Reactivos, sustancias peligrosas, cristalería, didácticos y caducidades.</p>
                                    </div>
                                    <div class="mt-5 pt-3 border-t border-white/10 flex items-center justify-between">
                                        <span class="text-3xs font-black text-teal-400 uppercase tracking-wider">Química</span>
                                        <span class="glass-btn text-xs px-3 py-1.5 rounded-lg font-black transition flex items-center gap-1"><span>Ingresar</span> &rarr;</span>
                                    </div>
                                </div>

                                <div id="space-card-oficina" onclick="selectSpace('oficina')" class="group glass-card rounded-xl p-5 border border-white/10 hover:border-blue-400/60 transition-all cursor-pointer flex flex-col justify-between">
                                    <div>
                                        <div class="w-11 h-11 rounded-lg bg-blue-500/15 text-blue-400 border border-blue-500/30 flex items-center justify-center mb-3 group-hover:bg-blue-600 group-hover:text-white transition">
                                            <i data-lucide="briefcase" class="w-5 h-5"></i>
                                        </div>
                                        <h3 class="text-base font-black group-hover:text-blue-400 transition">Inventario de Oficina</h3>
                                        <p class="text-xs text-slate-400 mt-1.5 leading-relaxed font-medium">Control de bienes, equipos de oficina, asignaciones a personal e insumos.</p>
                                    </div>
                                    <div class="mt-5 pt-3 border-t border-white/10 flex items-center justify-between">
                                        <span class="text-3xs font-black text-blue-400 uppercase tracking-wider">Oficina</span>
                                        <span class="glass-btn text-xs px-3 py-1.5 rounded-lg font-black transition flex items-center gap-1"><span>Ingresar</span> &rarr;</span>
                                    </div>
                                </div>

                                <div id="space-card-sistemas" onclick="selectSpace('sistemas')" class="group glass-card rounded-xl p-5 border border-white/10 hover:border-cyan-400/60 transition-all cursor-pointer flex flex-col justify-between">
                                    <div>
                                        <div class="w-11 h-11 rounded-lg bg-cyan-500/15 text-cyan-400 border border-cyan-500/30 flex items-center justify-center mb-3 group-hover:bg-cyan-600 group-hover:text-white transition">
                                            <i data-lucide="server" class="w-5 h-5"></i>
                                        </div>
                                        <h3 class="text-base font-black group-hover:text-cyan-400 transition">Laboratorio de Sistemas</h3>
                                        <p class="text-xs text-slate-400 mt-1.5 leading-relaxed font-medium">Equipos informáticos, servidores, mantenimiento preventivo y préstamos.</p>
                                    </div>
                                    <div class="mt-5 pt-3 border-t border-white/10 flex items-center justify-between">
                                        <span class="text-3xs font-black text-cyan-400 uppercase tracking-wider">Sistemas</span>
                                        <span class="glass-btn text-xs px-3 py-1.5 rounded-lg font-black transition flex items-center gap-1"><span>Ingresar</span> &rarr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: MI PERFIL -->
                <div id="space-tab-content-profile" class="p-6 hidden">
                    <div class="max-w-2xl mx-auto space-y-6">
                        <div class="glass-card rounded-xl p-6 border border-white/10 flex items-center gap-4">
                            <div class="w-16 h-16 rounded-xl bg-teal-500/15 text-teal-300 border border-teal-500/30 flex items-center justify-center font-black text-2xl">👤</div>
                            <div>
                                <h3 class="text-lg font-black text-white" id="space-profile-name">Cargando...</h3>
                                <p class="text-xs text-slate-300" id="space-profile-email">email@itma2.edu.mx</p>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="text-3xs font-black uppercase bg-teal-500/15 text-teal-300 border border-teal-500/30 px-2.5 py-0.5 rounded-md" id="space-profile-role">Rol</span>
                                    <span class="text-3xs font-black uppercase glass-pill px-2.5 py-0.5 rounded-md" id="space-profile-labs">Laboratorios Permitidos</span>
                                </div>
                            </div>
                        </div>

                        <div class="glass-card rounded-xl p-6 border border-white/10 space-y-4">
                            <h4 class="text-sm font-black text-white flex items-center gap-2 border-b border-white/10 pb-3">
                                <i data-lucide="key" class="w-4 h-4 text-teal-400"></i>
                                <span>Cambiar Contraseña</span>
                            </h4>
                            <form onsubmit="event.preventDefault(); handleSpaceChangePassword();" class="space-y-3">
                                <div>
                                    <label class="block text-3xs font-black uppercase tracking-wider mb-1 opacity-80">Contraseña Actual</label>
                                    <input type="password" id="profile-old-password" class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                </div>
                                <div>
                                    <label class="block text-3xs font-black uppercase tracking-wider mb-1 opacity-80">Nueva Contraseña</label>
                                    <input type="password" id="profile-new-password" class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                </div>
                                <div id="profile-pw-feedback" class="hidden text-2xs font-bold p-2.5 rounded-lg border"></div>
                                <button type="submit" class="bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs px-5 py-2.5 rounded-lg transition cursor-pointer">
                                    Actualizar Contraseña
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: ADMINISTRACIÓN DE USUARIOS -->
                <div id="space-tab-content-users" class="p-6 hidden">
                    <div class="space-y-6">
                        <div class="flex justify-between items-center glass-card p-4 rounded-xl border border-white/10">
                            <div>
                                <h3 class="text-sm font-extrabold text-white">Usuarios Registrados en el Sistema</h3>
                                <p class="text-2xs text-slate-400">Asigna laboratorios y gestiona permisos de acceso</p>
                            </div>
                            <button onclick="openSpaceUserModal()" class="bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs px-4 py-2 rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                                <i data-lucide="user-plus" class="w-4 h-4"></i>
                                <span>+ Crear Nuevo Usuario</span>
                            </button>
                        </div>

                        <div id="space-user-form-card" class="glass-card p-5 rounded-xl border border-white/10 hidden space-y-4">
                            <h4 class="text-xs font-bold text-teal-400 uppercase tracking-wider border-b border-white/10 pb-2" id="space-user-form-title">Registrar Usuario</h4>
                            <form onsubmit="event.preventDefault(); saveSpaceUser();" class="space-y-3">
                                <input type="hidden" id="space-user-edit-id">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-2xs font-bold text-slate-400 uppercase tracking-wider mb-1">Nombre de Usuario *</label>
                                        <input type="text" id="su-username" required class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                    </div>
                                    <div>
                                        <label class="block text-2xs font-bold text-slate-400 uppercase tracking-wider mb-1">Correo Electrónico</label>
                                        <input type="email" id="su-email" class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                    </div>
                                    <div>
                                        <label class="block text-2xs font-bold text-slate-400 uppercase tracking-wider mb-1">Contraseña</label>
                                        <input type="password" id="su-password" placeholder="Solo si deseas cambiarla" class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-2xs font-bold text-slate-400 uppercase tracking-wider mb-1">Rol</label>
                                        <select id="su-role" class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                            <option value="responsable">Responsable de Laboratorio</option>
                                            <option value="jefe">Jefe de Área</option>
                                            <option value="admin">Administrador General</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-2xs font-bold text-slate-400 uppercase tracking-wider mb-1">Estado</label>
                                        <select id="su-active" class="w-full glass-input px-3 py-2 text-xs font-semibold">
                                            <option value="1">Activo</option>
                                            <option value="0">Inactivo</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-2xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Laboratorio(s) Asignado(s)</label>
                                    <div class="flex flex-wrap gap-4 glass-card p-3 rounded-lg border border-white/10 text-xs font-semibold text-white">
                                        <label id="su-lab-all-wrapper" class="flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" id="su-lab-all" onchange="toggleSuLabAll(this.checked)" class="rounded text-teal-400">
                                            <span>🌐 Control Total (Todos los Laboratorios)</span>
                                        </label>
                                        <label id="su-lab-inventario-wrapper" class="flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" id="su-lab-inventario" class="su-lab-single rounded text-teal-400">
                                            <span>🧪 Química</span>
                                        </label>
                                        <label id="su-lab-oficina-wrapper" class="flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" id="su-lab-oficina" class="su-lab-single rounded text-teal-400">
                                            <span>💼 Oficina</span>
                                        </label>
                                        <label id="su-lab-sistemas-wrapper" class="flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" id="su-lab-sistemas" class="su-lab-single rounded text-teal-400">
                                            <span>💻 Sistemas</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" onclick="closeSpaceUserModal()" class="px-4 py-2 glass-btn rounded-lg text-xs font-bold">Cancelar</button>
                                    <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-500 text-white font-bold rounded-lg text-xs">Guardar Usuario</button>
                                </div>
                            </form>
                        </div>

                        <div class="glass-table-container">
                            <table class="glass-table w-full text-left">
                                <thead>
                                    <tr class="border-b border-white/10 text-2xs uppercase tracking-wider">
                                        <th class="p-3 font-bold">Usuario</th>
                                        <th class="p-3 font-bold">Email</th>
                                        <th class="p-3 font-bold">Rol</th>
                                        <th class="p-3 font-bold">Laboratorios Asignados</th>
                                        <th class="p-3 font-bold text-center">Estado</th>
                                        <th class="p-3 font-bold text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="space-users-table-body" class="text-xs font-medium divide-y divide-white/5">
                                    <tr><td colspan="6" class="p-4 text-center text-slate-400">Cargando usuarios...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-8 py-3 border-t border-white/10 text-center text-xs text-slate-400 shrink-0">
                El laboratorio seleccionado se mantendrá activo al iniciar. Puedes cambiar de laboratorio en cualquier momento desde el menú superior.
            </div>
        </div>
    </div>

    <!-- MODAL DE ACCESO MÓVIL POR CÓDIGO QR -->
    <div id="mobile-web-qr-modal" class="fixed inset-0 bg-slate-950/70 z-50 flex items-center justify-center hidden no-print p-4">
        <div class="glass-modal border border-white/15 rounded-xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col scale-95 opacity-0 transition-all duration-200 transform" id="mobile-web-qr-content">
            <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-sky-500/20 text-sky-400 border border-sky-500/30">
                        <i data-lucide="smartphone" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold">Acceso en Teléfono Móvil</h3>
                        <p class="text-3xs text-sky-400 font-medium">Abre el sistema directamente en tu navegador móvil</p>
                    </div>
                </div>
                <button onclick="closeMobileWebQrModal()" class="glass-btn p-2 rounded-lg transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-5 text-center">
                <p class="text-xs text-slate-400 max-w-md mx-auto">
                    Apunta con la cámara de tu teléfono a este código QR para abrir el sistema en tu navegador web:
                </p>
                <div class="flex justify-center">
                    <div class="p-4 bg-white rounded-xl border-2 border-sky-500/40 inline-block">
                        <div id="mobile-web-qr-container" class="flex items-center justify-center min-w-[210px] min-h-[210px]">
                            <span class="text-xs text-slate-500 font-medium">Generando QR...</span>
                        </div>
                    </div>
                </div>
                <div class="rounded-lg p-3.5 border border-white/10 space-y-2 text-left">
                    <span class="text-3xs font-extrabold uppercase tracking-wider text-slate-400 block">Dirección Web Local (Wi-Fi)</span>
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg border border-white/10">
                        <span id="mobile-web-qr-url" class="font-mono text-xs sm:text-sm font-bold text-teal-400 select-all truncate">Cargando...</span>
                        <button type="button" onclick="copyMobileWebUrl()" id="btn-copy-mobile-url" class="px-2.5 py-1 bg-sky-500/20 hover:bg-sky-500/30 text-sky-300 text-3xs font-bold rounded-md border border-sky-500/30 transition flex items-center gap-1 shrink-0 cursor-pointer">
                            <i data-lucide="copy" class="w-3 h-3"></i>
                            <span id="copy-btn-label">Copiar</span>
                        </button>
                    </div>
                </div>
                <div class="text-left bg-sky-950/25 border border-sky-500/25 rounded-lg p-3.5 space-y-1.5 text-2xs sm:text-xs text-slate-300">
                    <div class="flex items-start gap-2">
                        <span class="text-emerald-400 font-bold">●</span>
                        <span>Tu teléfono y esta computadora deben estar conectados a la <strong>misma red Wi-Fi</strong>.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-sky-400 font-bold">●</span>
                        <span>La primera vez que entres en tu teléfono, verás una <strong>Sala de Espera</strong> por seguridad hasta que el administrador lo apruebe.</span>
                    </div>
                </div>
            </div>
            <div class="px-6 py-3 border-t border-white/10 flex justify-between items-center text-xs">
                <span class="text-3xs text-slate-400">ITMA II • LabKeep Web Móvil</span>
                <button type="button" onclick="closeMobileWebQrModal()" class="px-5 py-2 rounded-lg glass-btn font-bold transition cursor-pointer">
                    Entendido / Cerrar
                </button>
            </div>
        </div>
    </div>
