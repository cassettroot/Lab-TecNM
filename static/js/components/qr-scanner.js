// QR Scanner Component con soporte completo para Streaming y Captura de Foto Nativa (Compatible con HTTP en Móviles)

async function handleScannedQrResult(decodedText) {
    if (!decodedText || typeof decodedText !== 'string') return;
    const text = decodedText.trim();
    if (!text) return;

    // Si es enlace externo
    if (text.startsWith('http://') || text.startsWith('https://')) {
        const openLink = confirm(`El código QR contiene un enlace externo:\n\n${text}\n\n¿Deseas abrirlo en una nueva pestaña?`);
        if (openLink) {
            window.open(text, '_blank');
        }
        return;
    }

    try {
        const res = await fetch('/api/scan-qr', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ qr_code: text })
        }).then(r => r.json());

        if (res.status === 'success') {
            let categoryUrl = 'substances';
            if (res.type === 'substance') categoryUrl = 'substances';
            else if (res.type === 'chemical_material') categoryUrl = 'chemical-materials';
            else if (res.type === 'didactic_material') categoryUrl = 'didactic-materials';
            else if (res.type === 'equipment' || res.type === 'equipo') categoryUrl = 'equipos';

            window.location.hash = `#/${categoryUrl}/${res.data.id}`;
        } else {
            alert(res.message || `No se encontró ningún elemento asociado al código: "${text}"`);
        }
    } catch (err) {
        alert(`Error al procesar el código QR: ${err.message}`);
    }
}

async function startQrScanner() {
    const feedback = document.getElementById('scanner-feedback');
    const startBtn = document.getElementById('btn-start-scanner');
    const stopBtn = document.getElementById('btn-stop-scanner');

    // Verificar si el navegador soporta getUserMedia en el contexto actual
    const hasMediaDevices = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
    const isSecure = window.isSecureContext || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';

    if (!hasMediaDevices || !isSecure) {
        if (feedback) {
            feedback.classList.remove('hidden');
            feedback.innerHTML = `
                <div class="p-4 bg-amber-500/20 border border-amber-500/40 rounded-2xl text-amber-200 text-xs text-left space-y-2 max-w-md mx-auto">
                    <div class="flex items-center gap-2 font-black text-amber-300">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-400"></i>
                        <span>Transmisión en Vivo no disponible en HTTP</span>
                    </div>
                    <p class="leading-relaxed">
                        Los navegadores móviles requieren HTTPS para transmitir video en continuo por red local.
                    </p>
                    <p class="font-bold text-white">
                        👉 ¡Usa el botón verde <strong>"Tomar Foto al QR"</strong> abajo! Abre tu cámara de forma instantánea y lee el QR de inmediato.
                    </p>
                    <button type="button" onclick="triggerQrCameraCapture()" class="w-full mt-2 py-2.5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black rounded-xl text-xs flex items-center justify-center gap-2 shadow-lg transition">
                        <i data-lucide="camera" class="w-4 h-4"></i>
                        <span>Abrir Cámara Nativa Ahora</span>
                    </button>
                </div>
            `;
            if (window.lucide) window.lucide.createIcons();
        }
        return;
    }

    if (feedback) feedback.classList.add('hidden');
    if (startBtn) startBtn.classList.add('hidden');
    if (stopBtn) stopBtn.classList.remove('hidden');

    try {
        if (typeof Html5Qrcode === 'undefined') {
            throw new Error("Librería de escaneo no cargada aún.");
        }

        // Si había una instancia previa, limpiarla de forma segura
        stopQrScanner();

        state.html5QrScanner = new Html5Qrcode("reader");

        await state.html5QrScanner.start(
            { facingMode: "environment" },
            {
                fps: 10,
                qrbox: { width: 250, height: 250 }
            },
            async (decodedText) => {
                stopQrScanner();
                handleScannedQrResult(decodedText);
            },
            (errorMessage) => {
                // Errores menores de cuadro no decodificado, se ignoran
            }
        );
    } catch (err) {
        console.warn("Error al iniciar cámara streaming:", err);
        if (feedback) {
            feedback.classList.remove('hidden');
            feedback.innerHTML = `
                <div class="p-4 bg-rose-500/20 border border-rose-500/40 rounded-2xl text-rose-200 text-xs text-left space-y-2 max-w-md mx-auto">
                    <div class="flex items-center gap-2 font-black text-rose-300">
                        <i data-lucide="camera-off" class="w-4 h-4 text-rose-400"></i>
                        <span>No se pudo iniciar la cámara en directo</span>
                    </div>
                    <p class="leading-relaxed">${err.message || err}</p>
                    <p class="font-bold text-white">
                        👉 Puedes usar el botón <strong>"Tomar Foto al QR"</strong> para capturar con la cámara sin restricciones de navegador.
                    </p>
                    <button type="button" onclick="triggerQrCameraCapture()" class="w-full mt-2 py-2.5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black rounded-xl text-xs flex items-center justify-center gap-2 shadow-lg transition">
                        <i data-lucide="camera" class="w-4 h-4"></i>
                        <span>Tomar Foto al Código QR</span>
                    </button>
                </div>
            `;
            if (window.lucide) window.lucide.createIcons();
        }
        stopQrScanner();
    }
}

function stopQrScanner() {
    try {
        const startBtn = document.getElementById('btn-start-scanner');
        const stopBtn = document.getElementById('btn-stop-scanner');
        if (startBtn) startBtn.classList.remove('hidden');
        if (stopBtn) stopBtn.classList.add('hidden');

        if (state.html5QrScanner) {
            const scanner = state.html5QrScanner;
            state.html5QrScanner = null; // Desvincular inmediatamente de state para evitar bloqueos
            if (scanner.isScanning) {
                scanner.stop().then(() => {
                    try { scanner.clear(); } catch(e) {}
                }).catch(err => {
                    console.warn("Aviso al detener Html5Qrcode:", err);
                    try { scanner.clear(); } catch(e) {}
                });
            } else {
                try { scanner.clear(); } catch(e) {}
            }
        }
    } catch (e) {
        console.warn("Excepción silenciada en stopQrScanner:", e);
    }
}

function triggerQrCameraCapture() {
    const input = document.getElementById('qr-camera-capture-input');
    if (input) input.click();
}

function triggerQrGalleryUpload() {
    const input = document.getElementById('qr-gallery-input');
    if (input) input.click();
}

async function handleQrFileSelected(input) {
    if (!input || !input.files || input.files.length === 0) return;
    const file = input.files[0];
    const feedback = document.getElementById('scanner-feedback');

    if (feedback) {
        feedback.classList.remove('hidden');
        feedback.innerHTML = `
            <div class="flex flex-col items-center justify-center gap-2 text-teal-400 font-bold p-6">
                <i data-lucide="loader" class="w-8 h-8 animate-spin text-teal-400"></i>
                <span class="text-sm">Analizando foto del código QR...</span>
                <span class="text-3xs text-slate-400">Decodificando píxeles...</span>
            </div>
        `;
        if (window.lucide) window.lucide.createIcons();
    }

    try {
        let scanner = state.html5QrScanner;
        if (!scanner) {
            scanner = new Html5Qrcode("reader");
        }

        const decodedText = await scanner.scanFile(file, true);

        if (feedback) {
            feedback.innerHTML = `
                <div class="flex items-center justify-center gap-2 text-emerald-300 font-black p-4 bg-emerald-950/80 rounded-2xl border border-emerald-500/50">
                    <i data-lucide="check-circle" class="w-6 h-6 text-emerald-400"></i>
                    <span class="text-sm">¡Código QR detectado correctamente!</span>
                </div>
            `;
            if (window.lucide) window.lucide.createIcons();
        }

        setTimeout(() => {
            handleScannedQrResult(decodedText);
        }, 350);
    } catch (err) {
        console.warn("Error al escanear archivo de imagen QR:", err);
        if (feedback) {
            feedback.classList.remove('hidden');
            feedback.innerHTML = `
                <div class="p-4 bg-rose-950/80 border border-rose-500/50 rounded-2xl text-rose-200 text-xs space-y-2 max-w-md mx-auto text-left">
                    <div class="flex items-center gap-2 font-black text-rose-300 text-sm">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-rose-400 shrink-0"></i>
                        <span>No se detectó un código QR nítido</span>
                    </div>
                    <p class="leading-relaxed">
                        Asegúrate de que la cámara esté enfocada, el código no tenga reflejos fuertes y ocupe buena parte de la foto.
                    </p>
                    <div class="flex gap-2 pt-1">
                        <button type="button" onclick="triggerQrCameraCapture()" class="flex-1 py-2 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black rounded-xl text-xs flex items-center justify-center gap-1.5 transition">
                            <i data-lucide="camera" class="w-4 h-4"></i>
                            <span>Tomar otra foto</span>
                        </button>
                        <button type="button" onclick="triggerQrGalleryUpload()" class="flex-1 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 font-black rounded-xl text-xs flex items-center justify-center gap-1.5 transition">
                            <i data-lucide="image" class="w-4 h-4"></i>
                            <span>Elegir archivo</span>
                        </button>
                    </div>
                </div>
            `;
            if (window.lucide) window.lucide.createIcons();
        }
    } finally {
        input.value = '';
    }
}

window.startQrScanner = startQrScanner;
window.stopQrScanner = stopQrScanner;
window.triggerQrCameraCapture = triggerQrCameraCapture;
window.triggerQrGalleryUpload = triggerQrGalleryUpload;
window.handleQrFileSelected = handleQrFileSelected;
window.handleScannedQrResult = handleScannedQrResult;
