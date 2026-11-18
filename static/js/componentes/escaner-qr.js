// QR Scanner Component con cámara en directo (Html5Qrcode)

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
        const localhostUrl = `http://127.0.0.1:${window.location.port || 5000}/#/scan-qr`;
        if (feedback) {
            feedback.classList.remove('hidden');
            feedback.innerHTML = `
                <div class="qr-alert-warn p-4 bg-amber-500/20 border border-amber-500/40 rounded-2xl text-amber-200 text-xs text-left space-y-2.5 max-w-md mx-auto">
                    <div class="qr-alert-title flex items-center gap-2 font-black text-amber-300">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-400 shrink-0"></i>
                        <span>Cámara en vivo no disponible en este contexto</span>
                    </div>
                    <p class="leading-relaxed">
                        El navegador requiere <strong>localhost</strong>, <strong>127.0.0.1</strong> o <strong>HTTPS</strong> para permitir el acceso a la cámara. Puedes abrirlo en localhost o usar la búsqueda manual abajo.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-2 pt-1">
                        <a href="${localhostUrl}" class="flex-1 py-2.5 px-3 bg-sky-600 hover:bg-sky-500 text-white font-black rounded-xl text-xs flex items-center justify-center gap-2 shadow-md transition">
                            <i data-lucide="external-link" class="w-4 h-4 shrink-0"></i>
                            <span>Abrir en 127.0.0.1</span>
                        </a>
                        <button type="button" onclick="startQrScanner()" class="flex-1 py-2.5 px-3 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black rounded-xl text-xs flex items-center justify-center gap-2 shadow-lg transition cursor-pointer">
                            <i data-lucide="refresh-cw" class="w-4 h-4 shrink-0"></i>
                            <span>Reintentar Cámara</span>
                        </button>
                    </div>
                </div>
            `;
            if (window.lucide) window.lucide.createIcons();
        }
        return;
    }

    try {
        if (typeof Html5Qrcode === 'undefined') {
            throw new Error("Librería de escaneo no cargada aún.");
        }

        // Si había una instancia previa, esperar a detenerla de forma segura
        await stopQrScanner();

        if (feedback) feedback.classList.add('hidden');
        if (startBtn) startBtn.classList.add('hidden');
        if (stopBtn) stopBtn.classList.remove('hidden');

        const scanner = new Html5Qrcode("reader");
        state.html5QrScanner = scanner;

        const scanConfig = {
            fps: 10,
            qrbox: { width: 250, height: 250 }
        };
        const onScanSuccess = (decodedText) => {
            stopQrScanner();
            handleScannedQrResult(decodedText);
        };
        const onScanError = () => {
            // Errores menores de cuadro no decodificado, se ignoran
        };

        try {
            await scanner.start({ facingMode: "environment" }, scanConfig, onScanSuccess, onScanError);
        } catch (envErr) {
            try {
                await scanner.start({ facingMode: "user" }, scanConfig, onScanSuccess, onScanError);
            } catch (userErr) {
                const cameras = await Html5Qrcode.getCameras();
                if (!Array.isArray(cameras) || cameras.length === 0) {
                    throw envErr;
                }
                await scanner.start(cameras[0].id, scanConfig, onScanSuccess, onScanError);
            }
        }
    } catch (err) {
        console.warn("Error al iniciar cámara streaming:", err);
        await stopQrScanner();
        if (feedback) {
            feedback.classList.remove('hidden');
            feedback.innerHTML = `
                <div class="qr-alert-error p-4 bg-rose-500/20 border border-rose-500/40 rounded-2xl text-rose-200 text-xs text-left space-y-2 max-w-md mx-auto">
                    <div class="qr-alert-title flex items-center gap-2 font-black text-rose-300">
                        <i data-lucide="camera-off" class="w-4 h-4 text-rose-400 shrink-0"></i>
                        <span>No se pudo iniciar la cámara</span>
                    </div>
                    <p class="leading-relaxed">${err.message || err}</p>
                    <button type="button" onclick="startQrScanner()" class="w-full mt-2 py-2.5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black rounded-xl text-xs flex items-center justify-center gap-2 shadow-lg transition cursor-pointer">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>Reintentar Cámara</span>
                    </button>
                </div>
            `;
            if (window.lucide) window.lucide.createIcons();
        }
    }
}

async function stopQrScanner() {
    try {
        const startBtn = document.getElementById('btn-start-scanner');
        const stopBtn = document.getElementById('btn-stop-scanner');
        if (startBtn) startBtn.classList.remove('hidden');
        if (stopBtn) stopBtn.classList.add('hidden');

        if (state.html5QrScanner) {
            const scanner = state.html5QrScanner;
            state.html5QrScanner = null; // Desvincular inmediatamente de state para evitar bloqueos
            if (scanner.isScanning) {
                try {
                    await scanner.stop();
                } catch (err) {
                    console.warn("Aviso al detener Html5Qrcode:", err);
                }
            }
            try {
                scanner.clear();
            } catch (e) {}
        }
    } catch (e) {
        console.warn("Excepción silenciada en stopQrScanner:", e);
    }
}

window.startQrScanner = startQrScanner;
window.stopQrScanner = stopQrScanner;
window.handleScannedQrResult = handleScannedQrResult;
