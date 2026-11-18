function renderScanQrView(container) {
    const isHttpLan = !window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1';

    container.innerHTML = `
        <div class="max-w-xl mx-auto space-y-6 animate-fade-in text-center no-print px-1 sm:px-0">
            <!-- INPUTS OCULTOS DE CÁMARA NATIVA Y ARCHIVO (100% compatibles con HTTP en móviles) -->
            <input type="file" id="qr-camera-capture-input" accept="image/*" capture="environment" class="hidden" onchange="handleQrFileSelected(this)">
            <input type="file" id="qr-gallery-input" accept="image/*" class="hidden" onchange="handleQrFileSelected(this)">

            <!-- TARJETA PRINCIPAL DEL ESCÁNER -->
            <div class="glass-card border border-white/10 p-6 sm:p-8 rounded-3xl shadow-2xl flex flex-col items-center relative overflow-hidden">
                <div class="w-16 h-16 rounded-2xl bg-teal-500/15 border border-teal-500/30 text-teal-400 flex items-center justify-center mb-4 shadow-inner">
                    <i data-lucide="qr-code" class="w-8 h-8"></i>
                </div>
                <h3 class="font-black text-white text-xl sm:text-2xl">Escanear Código QR</h3>
                <p class="text-xs sm:text-sm text-slate-300 mt-2 max-w-sm leading-relaxed font-medium">
                    Apunta la cámara hacia el código QR de un reactivo, material o equipo para abrir su ficha técnica de inmediato.
                </p>

                ${isHttpLan ? `
                    <div class="mt-4 p-3 bg-teal-950/40 border border-teal-500/30 rounded-2xl text-2xs sm:text-xs text-teal-200 text-left flex items-start gap-2.5 w-full">
                        <i data-lucide="sparkles" class="w-4 h-4 text-teal-400 shrink-0 mt-0.5"></i>
                        <div>
                            <strong class="font-extrabold text-teal-300">Conectado por Red Local:</strong>
                            <p class="mt-0.5 text-slate-300">Usa el botón verde <strong>"Tomar Foto al QR"</strong> para abrir tu cámara de forma directa y segura.</p>
                        </div>
                    </div>
                ` : ''}

                <!-- VISOR DE CÁMARA / FEEDBACK -->
                <div class="w-full mt-6 bg-slate-950/80 rounded-2xl overflow-hidden aspect-video border border-white/10 relative shadow-2xl flex items-center justify-center">
                    <div id="reader" class="w-full h-full object-cover"></div>
                    <div id="scanner-feedback" class="absolute inset-0 flex items-center justify-center bg-slate-950/85 text-xs sm:text-sm font-bold text-slate-300 p-4 text-center">
                        <div class="flex flex-col items-center gap-2">
                            <i data-lucide="scan" class="w-8 h-8 text-teal-400 opacity-60"></i>
                            <span>Listo para escanear código QR</span>
                        </div>
                    </div>
                </div>

                <!-- BOTONES DE ACCIÓN PRINCIPALES -->
                <div class="flex flex-col sm:flex-row gap-3 w-full mt-6">
                    <!-- Botón Principal Móvil: Tomar Foto (Cámara Nativa por input capture) -->
                    <button type="button" onclick="triggerQrCameraCapture()" class="flex-1 py-3.5 px-4 bg-emerald-500 hover:bg-emerald-400 active:scale-98 text-slate-950 font-black rounded-2xl flex items-center justify-center gap-2 shadow-lg hover:shadow-emerald-500/20 transition cursor-pointer text-sm">
                        <i data-lucide="camera" class="w-5 h-5"></i>
                        <span>Tomar Foto al QR</span>
                    </button>

                    <!-- Botón Galería -->
                    <button type="button" onclick="triggerQrGalleryUpload()" class="py-3.5 px-4 bg-slate-900/80 hover:bg-slate-800 active:scale-98 text-slate-200 border border-slate-700/80 font-bold rounded-2xl flex items-center justify-center gap-2 transition cursor-pointer text-sm">
                        <i data-lucide="image" class="w-5 h-5 text-cyan-400"></i>
                        <span>Galería</span>
                    </button>
                </div>

                <!-- OPCIÓN SECUNDARIA: TRANSMISIÓN EN DIRECTO -->
                <div class="w-full mt-3 flex items-center justify-center">
                    <button id="btn-start-scanner" onclick="startQrScanner()" class="text-xs font-bold text-slate-400 hover:text-teal-300 py-2 px-3 rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="video" class="w-3.5 h-3.5 text-teal-400"></i>
                        <span>Transmitir video en vivo (Webcam / HTTPS)</span>
                    </button>
                    <button id="btn-stop-scanner" onclick="stopQrScanner()" class="hidden text-xs font-bold text-rose-400 hover:text-rose-300 py-2 px-3 rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="video-off" class="w-3.5 h-3.5 text-rose-400"></i>
                        <span>Detener Video en Vivo</span>
                    </button>
                </div>
            </div>

            <!-- BÚSQUEDA MANUAL DE CÓDIGO -->
            <div class="glass-card border border-white/10 p-5 rounded-3xl text-left shadow-xl">
                <h4 class="font-extrabold text-xs sm:text-sm text-white mb-2 flex items-center gap-2">
                    <i data-lucide="keyboard" class="w-4 h-4 text-teal-400"></i>
                    <span>Ingresar código manualmente</span>
                </h4>
                <div class="flex gap-2">
                    <input id="manual-qr-input" type="text" placeholder="Ej. LAB-SUB-39 o LAB-MAT-12" class="flex-1 bg-slate-900/80 border border-slate-700/80 px-4 py-2.5 rounded-xl text-xs sm:text-sm outline-none text-white font-semibold focus:border-teal-400 transition placeholder:text-slate-500">
                    <button onclick="handleManualQrSubmit()" class="px-5 py-2.5 bg-teal-600 hover:bg-teal-500 text-white rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-1.5 cursor-pointer shadow-md">
                        <i data-lucide="search" class="w-4 h-4"></i>
                        <span>Buscar</span>
                    </button>
                </div>
            </div>
        </div>
    `;

    if (window.lucide) window.lucide.createIcons();

    // Soporte de Enter en el input manual
    const manualInput = document.getElementById('manual-qr-input');
    if (manualInput) {
        manualInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') handleManualQrSubmit();
        });
    }
}

async function handleManualQrSubmit() {
    const input = document.getElementById('manual-qr-input');
    if (!input || !input.value.trim()) return;
    const code = input.value.trim();

    if (typeof handleScannedQrResult === 'function') {
        handleScannedQrResult(code);
    }
}

window.renderScanQrView = renderScanQrView;
window.handleManualQrSubmit = handleManualQrSubmit;
