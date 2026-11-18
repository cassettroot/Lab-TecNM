// Manejo de Cámara y Captura de Fotos con soporte para Streaming y Captura Nativa Móvil en HTTP

async function startWebcamCapture() {
    const modal = document.getElementById('camera-modal');
    const video = document.getElementById('webcam-preview');

    const hasMediaDevices = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
    const isSecure = window.isSecureContext || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';

    // Si estamos en un navegador móvil en HTTP donde getUserMedia está bloqueado:
    if (!hasMediaDevices || !isSecure) {
        triggerNativePhotoCapture();
        return;
    }

    if (modal) modal.classList.remove('hidden');

    try {
        state.webcamStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: "environment" },
            audio: false
        });
        if (video) video.srcObject = state.webcamStream;
    } catch (err) {
        console.warn("No se pudo iniciar streaming de webcam:", err);
        // Fallback inmediato a captura nativa del teléfono
        closeCameraModal();
        triggerNativePhotoCapture();
    }
}

function triggerNativePhotoCapture() {
    let input = document.getElementById('native-camera-photo-input');
    if (!input) {
        input = document.createElement('input');
        input.id = 'native-camera-photo-input';
        input.type = 'file';
        input.accept = 'image/*';
        input.capture = 'environment';
        input.className = 'hidden';
        document.body.appendChild(input);

        input.addEventListener('change', async (e) => {
            if (!e.target.files || e.target.files.length === 0) return;
            const file = e.target.files[0];
            const reader = new FileReader();

            reader.onload = async (event) => {
                const base64Image = event.target.result;
                try {
                    const res = await fetch('/api/upload-photo', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ image: base64Image })
                    }).then(r => r.json());

                    if (res.status === 'success') {
                        if (typeof setFormPhoto === 'function') {
                            setFormPhoto(res.image_path);
                        }
                    } else {
                        alert("Error al guardar foto: " + res.message);
                    }
                } catch (err) {
                    alert("Error al subir foto: " + err.message);
                } finally {
                    input.value = '';
                }
            };

            reader.readAsDataURL(file);
        });
    }

    input.click();
}

function closeCameraModal() {
    const modal = document.getElementById('camera-modal');
    if (modal) modal.classList.add('hidden');
    stopWebcam();
}

function stopWebcam() {
    try {
        if (state.webcamStream) {
            state.webcamStream.getTracks().forEach(track => {
                try { track.stop(); } catch(e) {}
            });
            state.webcamStream = null;
        }
    } catch (e) {
        console.warn("Error al detener webcam:", e);
    }
}

async function capturePhoto() {
    const video = document.getElementById('webcam-preview');
    const canvas = document.getElementById('webcam-canvas');

    if (!video || !video.srcObject) return;

    const ctx = canvas.getContext('2d');
    canvas.width = video.videoWidth || 640;
    canvas.height = video.videoHeight || 480;
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    const base64Image = canvas.toDataURL('image/jpeg');

    closeCameraModal();

    try {
        const res = await fetch('/api/upload-photo', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ image: base64Image })
        }).then(r => r.json());

        if (res.status === 'success') {
            if (typeof setFormPhoto === 'function') {
                setFormPhoto(res.image_path);
            }
        } else {
            alert(res.message);
        }
    } catch (err) {
        alert("Error al capturar foto: " + err.message);
    }
}

window.startWebcamCapture = startWebcamCapture;
window.triggerNativePhotoCapture = triggerNativePhotoCapture;
window.closeCameraModal = closeCameraModal;
window.stopWebcam = stopWebcam;
window.capturePhoto = capturePhoto;
