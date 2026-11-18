<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sala de Espera - Laboratorio ITMA II</title>
    <script src="/vendor/tailwindcss.js"></script>
    <script src="/vendor/lucide.min.js"></script>
    <style>
        body { background-color: #090d14; color: #f8fafc; font-family: 'Outfit', system-ui, -apple-system, sans-serif; }
        .spinner {
            border: 3px solid #1e293b;
            width: 44px; height: 44px; border-radius: 50%;
            border-left-color: #14b8a6; animation: spin 1s linear infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="bg-[#111823] border border-[#1e293b] rounded-xl p-8 max-w-md w-full text-center space-y-6">
        <div class="w-16 h-16 bg-[#0e141e] rounded-xl mx-auto flex items-center justify-center border border-[#1e293b]">
            <i data-lucide="shield-alert" class="w-8 h-8 text-teal-400"></i>
        </div>

        <div>
            <h1 class="text-xl font-black text-white tracking-tight">Acceso Restringido</h1>
            <p class="text-sm text-slate-400 mt-2">Dispositivo no reconocido en la red local. Se ha enviado una solicitud al administrador.</p>
        </div>

        <div id="status-container" class="bg-[#0e141e] border border-[#1e293b] rounded-xl p-6">
            <div class="spinner mx-auto mb-4"></div>
            <p class="text-sm font-bold text-teal-400">Esperando aprobación...</p>
            <p class="text-xs text-slate-400 mt-2">No cierres esta ventana. Accederás automáticamente cuando el administrador te dé permiso.</p>
        </div>

        <div id="error-container" class="hidden bg-rose-950/30 border border-rose-500/30 rounded-xl p-6">
            <i data-lucide="x-circle" class="w-10 h-10 text-rose-500 mx-auto mb-3"></i>
            <p class="text-sm font-bold text-rose-400">Acceso Denegado</p>
            <p class="text-xs text-rose-300/70 mt-2">El administrador ha rechazado tu solicitud de conexión.</p>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function checkStatus() {
            fetch('/api/auth/device-status')
                .then(res => {
                    if (res.status === 403) {
                        document.getElementById('status-container').classList.add('hidden');
                        document.getElementById('error-container').classList.remove('hidden');
                        return null;
                    }
                    if (!res.ok) throw new Error('Network error');
                    return res.json();
                })
                .then(data => {
                    if (!data) return;
                    if (data.status === 'APPROVED') {
                        window.location.href = '/';
                    } else if (data.status === 'REJECTED') {
                        document.getElementById('status-container').classList.add('hidden');
                        document.getElementById('error-container').classList.remove('hidden');
                    } else {
                        setTimeout(checkStatus, 3000);
                    }
                })
                .catch(() => {
                    setTimeout(checkStatus, 5000);
                });
        }

        setTimeout(checkStatus, 2000);
    </script>
</body>
</html>
