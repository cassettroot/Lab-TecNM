# Ejecutable de LabKeep para Debian, Linux Mint y Ubuntu (con acceso a cámara)

Guía de funcionamiento, instalación y ejecución del lanzador nativo de **LabKeep (ITMA II)** para distribuciones basadas en Debian: **Debian 12/13**, **Ubuntu 22.04/24.04 LTS** y **Linux Mint 21/22**.

---

## 1. ¿Cómo funciona?

El ejecutable principal es [`run_labkeep_linux.sh`](../run_labkeep_linux.sh) (ubicado en la raíz del proyecto, equivalente a `run_laravel.bat` en Windows), apoyado por el proxy TLS opcional [`scripts/linux/https_proxy.py`](../scripts/linux/https_proxy.py).

Al ejecutarse realiza automáticamente los siguientes pasos:

1. **Verificación de entorno PHP:** Comprueba que exista PHP 8.1+ y las extensiones necesarias (`pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd`). Si falta alguna, ofrece instalarlas con `apt-get`.
2. **Diagnóstico de cámara en Linux:** Revisa la presencia de nodos `/dev/video*`, los permisos de lectura/escritura del usuario actual, pertenencia al grupo `video` y posibles bloqueos de cámara en navegadores empaquetados como **Snap** (Ubuntu) o **Flatpak** (Linux Mint / Debian).
3. **Preparación automática:** Crea `laravel-app/.env` (si no existe), asegura las carpetas de almacenamiento/subidas y ejecuta `php laravel-app/artisan migrate` para verificar las bases SQLite.
4. **Inicio del servidor Laravel:** Arranca el servidor local en `http://0.0.0.0:5000` (con 4 workers concurrentes en Linux). Si el servidor ya estaba encendido, evita duplicarlo y solo abre la aplicación.
5. **Contexto seguro para acceso a cámara:**
   - **En la misma PC Linux (modo por defecto):** Abre `http://localhost:5000/` en ventana tipo aplicación (`--app=` en Chrome/Chromium/Brave/Edge, o Firefox/`xdg-open`). Los navegadores consideran `localhost` un **contexto seguro**, por lo que la cámara web (captura de fotos, escáner QR y chequeo de inventario) funciona de inmediato.
   - **Desde celulares o tablets en la red Wi-Fi (`--https`):** Los navegadores móviles bloquean `getUserMedia` sobre `http://192.168.x.x`. Al activar `--https`, el ejecutable genera un certificado TLS local autofirmado con `openssl` (en `laravel-app/storage/certs/`) e inicia `scripts/linux/https_proxy.py` en el puerto `5443`, reenviando tráfico HTTPS de forma segura hacia Laravel mientras conserva la IP real del cliente para el control de aprobación de dispositivos.
6. **Cierre limpio:** Al presionar `Ctrl + C` o cerrar la terminal, detiene ordenadamente tanto el servidor Laravel como el proxy HTTPS.

---

## 2. Primera instalación (solo una vez)

Abre una terminal dentro de la carpeta del proyecto (`Lab-TecNM`) y ejecuta:

```bash
# 1. Dar permiso de ejecución al script
chmod +x run_labkeep_linux.sh scripts/linux/https_proxy.py

# 2. Instalar PHP, extensiones, openssl, v4l-utils y configurar permisos de cámara
./run_labkeep_linux.sh --install-deps
```

> **Importante sobre la cámara:** `--install-deps` agrega automáticamente tu usuario al grupo `video` (`sudo usermod -aG video $USER`) y conecta el permiso `:camera` si usas Firefox o Chromium por Snap en Ubuntu. Si tu usuario no estaba en el grupo `video`, **cierra sesión y vuelve a iniciar sesión** una vez para que el sistema aplique el nuevo grupo.

### Crear acceso directo en el Escritorio y Menú de Aplicaciones (opcional)

Para abrir LabKeep con doble clic como cualquier programa instalado:

```bash
./run_labkeep_linux.sh --install-desktop
```

Esto crea:
- El icono en el menú de aplicaciones (`~/.local/share/applications/labkeep.desktop`).
- Un acceso directo en el Escritorio (`LabKeep.desktop`).
- Acciones rápidas al hacer **clic derecho** sobre el icono:
  - *Iniciar con HTTPS (Cámara en red Wi-Fi)*
  - *Diagnóstico de Cámara*

---

## 3. Cómo ejecutarlo

### A) Uso normal en la computadora del laboratorio (cámara local habilitada)

```bash
./run_labkeep_linux.sh
```

O haz doble clic en el icono **LabKeep - Laboratorio ITMA II** del escritorio/menú.
- Se abrirá `http://localhost:5000/`.
- La primera vez que abras la cámara o el escáner QR, haz clic en **Permitir** en el aviso del navegador.

### B) Uso con cámara y escáner QR desde celulares/tablets en la red Wi-Fi (HTTPS)

```bash
./run_labkeep_linux.sh --https
```

- En la **PC local** seguirá abriendo `http://localhost:5000/`.
- En **celulares o tablets** conectados al mismo Wi-Fi, abre la dirección HTTPS que imprime la terminal, por ejemplo:
  `https://192.168.1.50:5443/`
- La primera vez el navegador móvil mostrará una advertencia porque el certificado es local/autofirmado: elige **Configuración avanzada → Continuar al sitio**. A partir de ahí la cámara en vivo y el escáner QR funcionarán sin bloqueos.

### C) Verificar estado y permisos de la cámara

```bash
./run_labkeep_linux.sh --check-camera
```

Muestra los dispositivos `/dev/video*` detectados, si tu usuario tiene permisos de lectura/escritura, pertenencia al grupo `video` y el estado de permisos en Snap/Flatpak.

---

## 4. Todas las opciones disponibles

| Opción | Descripción |
|---|---|
| *(sin opciones)* | Inicia LabKeep en HTTP (`5000`) y abre `http://localhost:5000/` en ventana app. |
| `--https` | Activa además el proxy HTTPS (`5443`) para cámara/QR en celulares por Wi-Fi. |
| `--port <N>` | Cambia el puerto HTTP de Laravel (por defecto: `5000`). |
| `--https-port <N>` | Cambia el puerto HTTPS del proxy local (por defecto: `5443`). |
| `--host <IP>` | Cambia la interfaz de red de escucha (por defecto: `0.0.0.0`). |
| `--tab` | Abre LabKeep en una pestaña normal en lugar de ventana de aplicación. |
| `--no-browser` | Inicia únicamente el servidor (ideal para equipos sin monitor o servidores). |
| `--check-camera` | Ejecuta el diagnóstico completo de cámara y permisos en Linux. |
| `--install-deps` | Instala dependencias con `apt-get` y configura grupo `video` / Snap. |
| `--install-desktop` | Crea el icono ejecutable en el Escritorio y Menú de Aplicaciones. |
| `--uninstall-desktop` | Elimina los accesos directos creados. |
| `-h`, `--help` | Muestra la ayuda rápida en terminal. |

---

## 5. Solución de problemas de cámara en Debian / Mint / Ubuntu

1. **"Permiso denegado" al abrir la cámara en la PC:**
   - Ejecuta `./run_labkeep_linux.sh --check-camera`.
   - Asegúrate de estar en el grupo `video`:
     ```bash
     sudo usermod -aG video "$USER"
     ```
     Luego cierra sesión y vuelve a entrar.

2. **Ubuntu (Firefox o Chromium instalados por Snap) no ven la webcam:**
   ```bash
   sudo snap connect firefox:camera
   sudo snap connect chromium:camera
   ```

3. **Linux Mint / Debian (navegador instalado por Flatpak) no detecta la cámara:**
   - Habilita el acceso a dispositivos/cámara desde **Flatseal**, o ejecuta:
     ```bash
     flatpak override --user --device=all org.chromium.Chromium
     ```
     *(Reemplaza `org.chromium.Chromium` por el ID de tu navegador Flatpak, que puedes ver con `flatpak list --app`).*

4. **Error `bad interpreter: /usr/bin/env: 'bash\r'` al copiar desde Windows:**
   - Convierte los saltos de línea a formato Unix (LF) y vuelve a ejecutar:
     ```bash
     sed -i 's/\r$//' run_labkeep_linux.sh scripts/linux/https_proxy.py
     chmod +x run_labkeep_linux.sh scripts/linux/https_proxy.py
     ```

5. **El firewall (`ufw`) impide conectar desde celulares en la red Wi-Fi:**
   ```bash
   sudo ufw allow 5000/tcp
   sudo ufw allow 5443/tcp
   ```

---

## 6. Cómo actualizar otra laptop a esta nueva versión desde GitHub

### Opción A: La otra laptop ya tiene el repositorio clonado (forma recomendada)

```bash
cd Lab-TecNM
git pull origin main
chmod +x run_labkeep_linux.sh scripts/linux/https_proxy.py
```

Si `git pull` te indica que hay cambios locales en las bases de datos (`database/*.db`):

- **Si quieres CONSERVAR los datos registrados en esa laptop:**
  ```bash
  # 1. Guardar copia de seguridad de tus bases locales
  cp -r database database_respaldo_local

  # 2. Guardar cambios locales temporalmente y bajar la nueva versión
  git stash push -m "respaldo-local"
  git pull origin main

  # 3. Restaurar tus bases locales (si deseas mantener los datos de esa laptop)
  cp -r database_respaldo_local/* database/
  ```
- **Si quieres quedar EXACTAMENTE igual a GitHub (descartando cambios locales):**
  ```bash
  git fetch origin
  git reset --hard origin/main
  chmod +x run_labkeep_linux.sh scripts/linux/https_proxy.py
  ```

### Opción B: La otra laptop aún NO tiene el repositorio

```bash
git clone https://github.com/cassettroot/Lab-TecNM.git
cd Lab-TecNM
chmod +x run_labkeep_linux.sh scripts/linux/https_proxy.py
./run_labkeep_linux.sh --install-deps
./run_labkeep_linux.sh
```

