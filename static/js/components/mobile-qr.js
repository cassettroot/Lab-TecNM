/**
 * Componente: Acceso Móvil por Código QR para LabKeep
 * Genera un código QR legible por cámaras de teléfonos celulares
 * para abrir el sistema en el navegador sin escribir la IP manualmente.
 */

let mobileQrInstance = null;
let currentMobileUrl = "";

async function openMobileWebQrModal() {
    const modal = document.getElementById('mobile-web-qr-modal');
    const content = document.getElementById('mobile-web-qr-content');
    const qrContainer = document.getElementById('mobile-web-qr-container');
    const urlDisplay = document.getElementById('mobile-web-qr-url');

    if (!modal) return;

    modal.classList.remove('hidden');
    setTimeout(() => {
        if (content) {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }
    }, 10);

    qrContainer.innerHTML = '<div class="py-12 text-slate-400 text-xs flex items-center gap-2 justify-center"><i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Obteniendo dirección de red...</div>';
    if (window.lucide) window.lucide.createIcons();

    let targetUrl = window.location.origin;

    try {
        // Consultar al backend la IP real en la red local (Wi-Fi)
        const res = await fetch('/api/auth/server-info');
        if (res.ok) {
            const json = await res.json();
            if (json.status === 'success' && json.data && json.data.server_url) {
                targetUrl = json.data.server_url;
            }
        }
    } catch (err) {
        console.warn("No se pudo obtener IP del servidor, usando fallback:", err);
    }

    if (!targetUrl.endsWith('/')) {
        targetUrl += '/';
    }

    currentMobileUrl = targetUrl;
    if (urlDisplay) {
        urlDisplay.textContent = targetUrl;
    }

    // Limpiar contenedor y generar QR nativo con qrcode.min.js
    qrContainer.innerHTML = '';

    if (typeof QRCode !== 'undefined') {
        mobileQrInstance = new QRCode(qrContainer, {
            text: targetUrl,
            width: 210,
            height: 210,
            colorDark: "#090e17",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M
        });
    } else {
        qrContainer.innerHTML = '<span class="text-rose-500 text-xs">Error cargando librería de QR</span>';
    }

    if (window.lucide) {
        window.lucide.createIcons();
    }
}

function closeMobileWebQrModal() {
    const modal = document.getElementById('mobile-web-qr-modal');
    const content = document.getElementById('mobile-web-qr-content');
    if (!modal) return;

    if (content) {
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
    }
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 250);
}

function copyMobileWebUrl() {
    if (!currentMobileUrl) return;
    navigator.clipboard.writeText(currentMobileUrl).then(() => {
        const lbl = document.getElementById('copy-btn-label');
        if (lbl) {
            lbl.textContent = "¡Copiado!";
            setTimeout(() => { lbl.textContent = "Copiar"; }, 2000);
        }
    }).catch(() => {
        prompt("Copia este enlace para tu teléfono:", currentMobileUrl);
    });
}

// Cerrar con Escape o clic fuera del modal
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('mobile-web-qr-modal');
        if (modal && !modal.classList.contains('hidden')) {
            closeMobileWebQrModal();
        }
    }
});
