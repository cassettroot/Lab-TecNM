#!/usr/bin/env bash
# ==============================================================================
# LabKeep - Ejecutable para Debian, Linux Mint y Ubuntu (con soporte de cámara)
# Laboratorio de Química - ITMA II / TecNM
# ==============================================================================
set -euo pipefail

# Resolver ruta real del proyecto (incluso si se llama por enlace simbólico o .desktop)
SOURCE_PATH="${BASH_SOURCE[0]}"
while [ -L "$SOURCE_PATH" ]; do
    DIR="$(cd -P "$(dirname "$SOURCE_PATH")" && pwd)"
    SOURCE_PATH="$(readlink "$SOURCE_PATH")"
    [[ "$SOURCE_PATH" != /* ]] && SOURCE_PATH="$DIR/$SOURCE_PATH"
done
PROJECT_DIR="$(cd -P "$(dirname "$SOURCE_PATH")" && pwd)"
cd "$PROJECT_DIR"

# Configuración por defecto
HOST="${LABKEEP_HOST:-0.0.0.0}"
PORT="${LABKEEP_PORT:-5000}"
HTTPS_PORT="${LABKEEP_HTTPS_PORT:-5443}"
ENABLE_HTTPS=0
OPEN_BROWSER=1
BROWSER_MODE="app"   # app | tab
ACTION="run"         # run | check-camera | install-deps | install-desktop | uninstall-desktop

PHP_PID=""
PROXY_PID=""

# Colores en terminal
if [ -t 1 ]; then
    C_RESET='\033[0m'
    C_BOLD='\033[1m'
    C_GREEN='\033[0;32m'
    C_CYAN='\033[0;36m'
    C_YELLOW='\033[1;33m'
    C_RED='\033[0;31m'
else
    C_RESET='' C_BOLD='' C_GREEN='' C_CYAN='' C_YELLOW='' C_RED=''
fi

info()  { printf "%b[INFO]%b %s\n"  "$C_CYAN"   "$C_RESET" "$*"; }
ok()    { printf "%b[OK]%b   %s\n"  "$C_GREEN"  "$C_RESET" "$*"; }
warn()  { printf "%b[AVISO]%b %s\n" "$C_YELLOW" "$C_RESET" "$*"; }
err()   { printf "%b[ERROR]%b %s\n" "$C_RED"    "$C_RESET" "$*" >&2; }

print_help() {
    cat <<EOF
LabKeep - Ejecutable para Debian, Linux Mint y Ubuntu

Uso:
  ./run_labkeep_linux.sh [opciones]

Opciones:
  --https                Activa acceso HTTPS (puerto $HTTPS_PORT) para usar cámara y
                         escáner QR en vivo desde celulares/tablets en la red Wi-Fi.
  --port <N>             Puerto HTTP del servidor Laravel (por defecto: 5000).
  --https-port <N>       Puerto HTTPS del proxy local (por defecto: 5443).
  --host <IP>            Dirección de escucha (por defecto: 0.0.0.0).
  --tab                  Abre el navegador en una pestaña normal (por defecto: ventana app).
  --no-browser           Inicia el servidor sin abrir el navegador automáticamente.
  --check-camera         Ejecuta diagnóstico de cámara, grupo 'video' y Snap/Flatpak.
  --install-deps         Instala dependencias PHP/cámara en Debian, Mint o Ubuntu (apt).
  --install-desktop      Crea el acceso directo de escritorio y menú de aplicaciones.
  --uninstall-desktop    Elimina los accesos directos de escritorio y menú.
  -h, --help             Muestra esta ayuda.

Ejemplos:
  ./run_labkeep_linux.sh
  ./run_labkeep_linux.sh --https
  ./run_labkeep_linux.sh --install-deps
  ./run_labkeep_linux.sh --install-desktop
  ./run_labkeep_linux.sh --check-camera
EOF
}

while [ $# -gt 0 ]; do
    case "$1" in
        --https)
            ENABLE_HTTPS=1
            shift
            ;;
        --port)
            PORT="${2:-}"
            [ -n "$PORT" ] || { err "Falta el valor para --port"; exit 1; }
            shift 2
            ;;
        --https-port)
            HTTPS_PORT="${2:-}"
            [ -n "$HTTPS_PORT" ] || { err "Falta el valor para --https-port"; exit 1; }
            shift 2
            ;;
        --host)
            HOST="${2:-}"
            [ -n "$HOST" ] || { err "Falta el valor para --host"; exit 1; }
            shift 2
            ;;
        --tab)
            BROWSER_MODE="tab"
            shift
            ;;
        --window|--app)
            BROWSER_MODE="app"
            shift
            ;;
        --no-browser)
            OPEN_BROWSER=0
            shift
            ;;
        --check-camera)
            ACTION="check-camera"
            shift
            ;;
        --install-deps)
            ACTION="install-deps"
            shift
            ;;
        --install-desktop)
            ACTION="install-desktop"
            shift
            ;;
        --uninstall-desktop)
            ACTION="uninstall-desktop"
            shift
            ;;
        -h|--help)
            print_help
            exit 0
            ;;
        *)
            err "Opción desconocida: $1"
            print_help
            exit 1
            ;;
    esac
done

detect_distro() {
    if [ -f /etc/os-release ]; then
        # shellcheck disable=SC1091
        . /etc/os-release
        DISTRO_ID="${ID:-linux}"
        DISTRO_NAME="${PRETTY_NAME:-Linux}"
    else
        DISTRO_ID="linux"
        DISTRO_NAME="Linux"
    fi
}

get_lan_ip() {
    local ip=""
    if command -v hostname >/dev/null 2>&1; then
        ip="$(hostname -I 2>/dev/null | awk '{print $1}' || true)"
    fi
    if [ -z "$ip" ] && command -v ip >/dev/null 2>&1; then
        ip="$(ip -4 route get 1.1.1.1 2>/dev/null | awk '/src/ {for(i=1;i<=NF;i++) if($i=="src") print $(i+1)}' | head -n1 || true)"
    fi
    printf "%s" "${ip:-127.0.0.1}"
}

check_php_requirements() {
    MISSING_EXTS=()
    if ! command -v php >/dev/null 2>&1; then
        return 1
    fi

    local php_ver
    php_ver="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;' 2>/dev/null || echo "0.0")"
    local major="${php_ver%%.*}"
    local minor="${php_ver#*.}"
    if [ "$major" -lt 8 ] || { [ "$major" -eq 8 ] && [ "$minor" -lt 1 ]; }; then
        warn "PHP $php_ver detectado. Se recomienda PHP 8.1 o superior."
        return 1
    fi

    local loaded
    loaded="$(php -m 2>/dev/null | tr '[:upper:]' '[:lower:]')"
    local req_exts=(pdo_sqlite sqlite3 mbstring openssl fileinfo zip gd)
    for ext in "${req_exts[@]}"; do
        if ! printf "%s\n" "$loaded" | grep -qx "$ext"; then
            MISSING_EXTS+=("$ext")
        fi
    done

    if [ "${#MISSING_EXTS[@]}" -gt 0 ]; then
        return 2
    fi
    return 0
}

install_apt_dependencies() {
    if ! command -v apt-get >/dev/null 2>&1; then
        err "No se encontró apt-get. Instala manualmente: php-cli, php-sqlite3, php-mbstring, php-zip, php-gd, openssl y v4l-utils."
        return 1
    fi

    local pkgs=(php-cli php-sqlite3 php-mbstring php-zip php-gd openssl v4l-utils python3)
    info "Instalando dependencias del sistema para Debian/Mint/Ubuntu: ${pkgs[*]}"
    sudo apt-get update
    sudo apt-get install -y "${pkgs[@]}"

    # Agregar usuario al grupo video para garantizar acceso a /dev/video*
    if ! id -nG "$USER" | grep -qw "video"; then
        info "Agregando usuario '$USER' al grupo 'video' para acceso a cámara..."
        sudo usermod -aG video "$USER" || true
        warn "Se agregó '$USER' al grupo 'video'. Cierra sesión y vuelve a entrar si la cámara aún pide permisos."
    fi

    # Conectar permisos de cámara en navegadores Snap (frecuente en Ubuntu)
    if command -v snap >/dev/null 2>&1; then
        for snap_browser in chromium firefox; do
            if snap list "$snap_browser" >/dev/null 2>&1; then
                info "Asegurando permiso de cámara para el paquete Snap '$snap_browser'..."
                sudo snap connect "${snap_browser}:camera" >/dev/null 2>&1 || true
            fi
        done
    fi

    ok "Dependencias instaladas correctamente."
}

check_camera_environment() {
    local verbose="${1:-0}"
    local cam_count=0
    local perm_issue=0

    [ "$verbose" -eq 1 ] && printf "\n%b=== Diagnóstico de Cámara (Debian / Mint / Ubuntu) ===%b\n" "$C_BOLD" "$C_RESET"

    shopt -s nullglob
    local devices=(/dev/video*)
    shopt -u nullglob

    if [ "${#devices[@]}" -eq 0 ]; then
        warn "No se detectaron cámaras locales (/dev/video*)."
        [ "$verbose" -eq 1 ] && info "Si usarás un celular/tablet en la red Wi-Fi para escanear QR, ejecuta: ./run_labkeep_linux.sh --https"
    else
        cam_count="${#devices[@]}"
        for dev in "${devices[@]}"; do
            local name_file="/sys/class/video4linux/$(basename "$dev")/name"
            local dev_name="Dispositivo de video"
            [ -r "$name_file" ] && dev_name="$(cat "$name_file" 2>/dev/null || echo "$dev_name")"

            if [ -r "$dev" ] && [ -w "$dev" ]; then
                [ "$verbose" -eq 1 ] && ok "$dev ($dev_name) -> lectura/escritura OK"
            else
                perm_issue=1
                warn "$dev ($dev_name) -> SIN permisos de lectura/escritura para '$USER'"
            fi
        done
        if [ "$verbose" -eq 0 ] && [ "$perm_issue" -eq 0 ]; then
            ok "Cámara local detectada ($cam_count nodo(s) /dev/video*) con permisos correctos."
        fi
    fi

    if id -nG "$USER" | grep -qw "video"; then
        [ "$verbose" -eq 1 ] && ok "Usuario '$USER' pertenece al grupo 'video'."
    else
        if [ "$perm_issue" -eq 1 ] || [ "$verbose" -eq 1 ]; then
            warn "Usuario '$USER' no está en el grupo 'video'. Para habilitar acceso directo ejecuta:"
            printf "        sudo usermod -aG video %s   (y reinicia tu sesión)\n" "$USER"
        fi
    fi

    if [ "$verbose" -eq 1 ] && command -v v4l2-ctl >/dev/null 2>&1; then
        info "Dispositivos reportados por v4l2-ctl:"
        v4l2-ctl --list-devices 2>/dev/null || true
    fi

    # Verificar navegadores Snap (Ubuntu)
    if command -v snap >/dev/null 2>&1; then
        for snap_browser in firefox chromium; do
            if snap list "$snap_browser" >/dev/null 2>&1; then
                if snap connections "$snap_browser" 2>/dev/null | grep -E "^camera[[:space:]]+${snap_browser}:camera[[:space:]]+-([[:space:]]|$)" >/dev/null 2>&1; then
                    warn "El navegador Snap '$snap_browser' tiene el permiso de cámara desconectado."
                    printf "        Ejecuta: sudo snap connect %s:camera\n" "$snap_browser"
                elif [ "$verbose" -eq 1 ]; then
                    ok "Navegador Snap '$snap_browser' tiene permiso :camera disponible."
                fi
            fi
        done
    fi

    # Verificar navegadores Flatpak (común en Linux Mint / Debian)
    if [ "$verbose" -eq 1 ] && command -v flatpak >/dev/null 2>&1; then
        if flatpak list --app 2>/dev/null | grep -iE 'chrome|chromium|firefox|brave|edge' >/dev/null 2>&1; then
            info "Se detectaron navegadores Flatpak. Si la cámara no aparece en Flatpak, habilita el permiso de dispositivos/cámara con Flatseal o:"
            printf "        flatpak override --user --device=all <ID_DEL_NAVEGADOR>\n"
        fi
    fi

    if [ "$verbose" -eq 1 ]; then
        info "Contexto seguro de cámara en navegador:"
        printf "  - En esta PC: http://localhost:%s (siempre permitido por el navegador)\n" "$PORT"
        printf "  - En red Wi-Fi (celulares/tablets): ejecuta con --https -> https://%s:%s\n" "$(get_lan_ip)" "$HTTPS_PORT"
    fi
}

prepare_laravel_env() {
    mkdir -p \
        "$PROJECT_DIR/database" \
        "$PROJECT_DIR/static/uploads" \
        "$PROJECT_DIR/laravel-app/storage/framework/views" \
        "$PROJECT_DIR/laravel-app/storage/framework/cache" \
        "$PROJECT_DIR/laravel-app/storage/logs" \
        "$PROJECT_DIR/laravel-app/storage/certs"

    if [ ! -f "$PROJECT_DIR/laravel-app/.env" ] && [ -f "$PROJECT_DIR/laravel-app/.env.example" ]; then
        cp "$PROJECT_DIR/laravel-app/.env.example" "$PROJECT_DIR/laravel-app/.env"
        ok "Archivo laravel-app/.env creado desde .env.example."
    fi

    php "$PROJECT_DIR/laravel-app/artisan" migrate >/dev/null
}

generate_https_cert() {
    local cert_dir="$PROJECT_DIR/laravel-app/storage/certs"
    local cert_file="$cert_dir/labkeep.crt"
    local key_file="$cert_dir/labkeep.key"
    local ip_file="$cert_dir/labkeep.ip"
    local lan_ip
    lan_ip="$(get_lan_ip)"

    if ! command -v openssl >/dev/null 2>&1; then
        err "Se requiere 'openssl' para generar el certificado HTTPS. Ejecuta: ./run_labkeep_linux.sh --install-deps"
        exit 1
    fi

    local prev_ip=""
    [ -f "$ip_file" ] && prev_ip="$(cat "$ip_file" 2>/dev/null || true)"

    if [ ! -f "$cert_file" ] || [ ! -f "$key_file" ] || [ "$prev_ip" != "$lan_ip" ]; then
        info "Generando certificado TLS local para localhost, 127.0.0.1 y $lan_ip..."
        local san="DNS:localhost,IP:127.0.0.1"
        if [ "$lan_ip" != "127.0.0.1" ]; then
            san="${san},IP:${lan_ip}"
        fi

        local openssl_cfg="$cert_dir/openssl.cnf"
        cat > "$openssl_cfg" <<EOF
[req]
default_bits = 2048
prompt = no
default_md = sha256
x509_extensions = v3_req
distinguished_name = dn

[dn]
CN = LabKeep ITMA II

[v3_req]
subjectAltName = $san
basicConstraints = CA:FALSE
keyUsage = digitalSignature, keyEncipherment
extendedKeyUsage = serverAuth
EOF
        openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
            -keyout "$key_file" \
            -out "$cert_file" \
            -config "$openssl_cfg" >/dev/null 2>&1
        chmod 600 "$key_file"
        printf "%s" "$lan_ip" > "$ip_file"
        ok "Certificado HTTPS generado en $cert_file"
    fi
}

is_server_running() {
    local check_url="http://127.0.0.1:${PORT}/api/health"
    if command -v curl >/dev/null 2>&1; then
        curl -fsS --max-time 1 "$check_url" >/dev/null 2>&1
        return $?
    elif command -v python3 >/dev/null 2>&1; then
        python3 -c "import urllib.request; urllib.request.urlopen('$check_url', timeout=1)" >/dev/null 2>&1
        return $?
    fi
    return 1
}

open_app_in_browser() {
    local target_url="$1"
    [ "$OPEN_BROWSER" -eq 1 ] || return 0

    if [ -z "${DISPLAY:-}" ] && [ -z "${WAYLAND_DISPLAY:-}" ]; then
        warn "No se detectó entorno gráfico (DISPLAY/WAYLAND_DISPLAY). Abre manualmente: $target_url"
        return 0
    fi

    # En modo ventana tipo app, priorizar navegadores Chromium (excelente soporte V4L2/WebRTC)
    if [ "$BROWSER_MODE" = "app" ]; then
        for browser in google-chrome chromium chromium-browser brave-browser microsoft-edge; do
            if command -v "$browser" >/dev/null 2>&1; then
                info "Abriendo LabKeep en ventana de aplicación ($browser): $target_url"
                nohup "$browser" --app="$target_url" --new-window >/dev/null 2>&1 &
                return 0
            fi
        done
    fi

    if command -v firefox >/dev/null 2>&1; then
        info "Abriendo LabKeep en Firefox: $target_url"
        nohup firefox "$target_url" >/dev/null 2>&1 &
        return 0
    fi

    if command -v xdg-open >/dev/null 2>&1; then
        info "Abriendo LabKeep en el navegador predeterminado: $target_url"
        nohup xdg-open "$target_url" >/dev/null 2>&1 &
        return 0
    fi

    warn "No se encontró navegador gráfico automático. Abre manualmente: $target_url"
}

install_desktop_shortcuts() {
    local app_dir="${XDG_DATA_HOME:-$HOME/.local/share}/applications"
    local desktop_file="$app_dir/labkeep.desktop"
    local icon_path="$PROJECT_DIR/static/img/icon.png"
    [ -f "$icon_path" ] || icon_path="utilities-terminal"

    mkdir -p "$app_dir"
    cat > "$desktop_file" <<EOF
[Desktop Entry]
Version=1.0
Type=Application
Name=LabKeep - Laboratorio ITMA II
Comment=Sistema de Inventario y Control de Laboratorio de Química (con soporte de cámara)
Exec="$PROJECT_DIR/run_labkeep_linux.sh"
Path=$PROJECT_DIR
Icon=$icon_path
Terminal=true
Categories=Education;Science;Utility;
StartupNotify=true
Actions=HTTPS;CheckCamera;

[Desktop Action HTTPS]
Name=Iniciar con HTTPS (Cámara en red Wi-Fi)
Exec="$PROJECT_DIR/run_labkeep_linux.sh" --https

[Desktop Action CheckCamera]
Name=Diagnóstico de Cámara
Exec=bash -c '"$PROJECT_DIR/run_labkeep_linux.sh" --check-camera; echo ""; read -rp "Presiona Enter para cerrar..."'
EOF
    chmod +x "$desktop_file"
    ok "Acceso directo creado en el menú de aplicaciones: $desktop_file"

    local desktop_dir=""
    if command -v xdg-user-dir >/dev/null 2>&1; then
        desktop_dir="$(xdg-user-dir DESKTOP 2>/dev/null || true)"
    fi
    if [ -z "$desktop_dir" ] || [ ! -d "$desktop_dir" ]; then
        if [ -d "$HOME/Escritorio" ]; then
            desktop_dir="$HOME/Escritorio"
        elif [ -d "$HOME/Desktop" ]; then
            desktop_dir="$HOME/Desktop"
        fi
    fi

    if [ -n "$desktop_dir" ] && [ -d "$desktop_dir" ]; then
        local desk_shortcut="$desktop_dir/LabKeep.desktop"
        cp "$desktop_file" "$desk_shortcut"
        chmod +x "$desk_shortcut"
        if command -v gio >/dev/null 2>&1; then
            gio set "$desk_shortcut" metadata::trusted true >/dev/null 2>&1 || true
        fi
        ok "Acceso directo creado en el escritorio: $desk_shortcut"
    fi

    if command -v update-desktop-database >/dev/null 2>&1; then
        update-desktop-database "$app_dir" >/dev/null 2>&1 || true
    fi
}

uninstall_desktop_shortcuts() {
    local app_dir="${XDG_DATA_HOME:-$HOME/.local/share}/applications"
    rm -f "$app_dir/labkeep.desktop"
    rm -f "$HOME/Desktop/LabKeep.desktop" "$HOME/Escritorio/LabKeep.desktop"
    if command -v xdg-user-dir >/dev/null 2>&1; then
        local desktop_dir
        desktop_dir="$(xdg-user-dir DESKTOP 2>/dev/null || true)"
        [ -n "$desktop_dir" ] && rm -f "$desktop_dir/LabKeep.desktop"
    fi
    ok "Accesos directos de LabKeep eliminados."
}

cleanup() {
    if [ -n "$PROXY_PID" ] && kill -0 "$PROXY_PID" >/dev/null 2>&1; then
        kill "$PROXY_PID" >/dev/null 2>&1 || true
        wait "$PROXY_PID" >/dev/null 2>&1 || true
    fi
    if [ -n "$PHP_PID" ] && kill -0 "$PHP_PID" >/dev/null 2>&1; then
        kill "$PHP_PID" >/dev/null 2>&1 || true
        wait "$PHP_PID" >/dev/null 2>&1 || true
    fi
}

# ==============================================================================
# Flujo principal
# ==============================================================================
detect_distro

case "$ACTION" in
    install-deps)
        install_apt_dependencies
        exit 0
        ;;
    check-camera)
        check_camera_environment 1
        exit 0
        ;;
    install-desktop)
        install_desktop_shortcuts
        exit 0
        ;;
    uninstall-desktop)
        uninstall_desktop_shortcuts
        exit 0
        ;;
esac

printf "%b=============================================================%b\n" "$C_BOLD" "$C_RESET"
printf "%b  LabKeep - Laboratorio ITMA II (%s)%b\n" "$C_BOLD" "$DISTRO_NAME" "$C_RESET"
printf "%b=============================================================%b\n" "$C_BOLD" "$C_RESET"

# 1. Verificar PHP y extensiones
set +e
check_php_requirements
PHP_CHECK_RC=$?
set -e

if [ "$PHP_CHECK_RC" -ne 0 ]; then
    if [ "$PHP_CHECK_RC" -eq 1 ]; then
        warn "No se encontró PHP 8.1+ en el sistema."
    else
        warn "Faltan extensiones PHP requeridas: ${MISSING_EXTS[*]}"
    fi

    if [ -t 0 ] && command -v apt-get >/dev/null 2>&1; then
        read -rp "¿Deseas instalar automáticamente las dependencias con apt? [S/n]: " resp
        resp="${resp:-S}"
        if [[ "$resp" =~ ^[SsYy]$ ]]; then
            install_apt_dependencies
            check_php_requirements || { err "Aún faltan requisitos de PHP tras la instalación."; exit 1; }
        else
            err "Instala las dependencias con: ./run_labkeep_linux.sh --install-deps"
            exit 1
        fi
    else
        err "Ejecuta primero: ./run_labkeep_linux.sh --install-deps"
        exit 1
    fi
fi

# 2. Verificar cámara y permisos
check_camera_environment 0

# 3. Si el servidor ya está corriendo, solo abrir el navegador
LOCAL_URL="http://localhost:${PORT}/"
if is_server_running; then
    ok "LabKeep ya se encuentra en ejecución en $LOCAL_URL"
    if [ "$ENABLE_HTTPS" -eq 1 ]; then
        warn "Para iniciar con --https, detén primero la instancia activa de LabKeep (Ctrl+C) y vuelve a ejecutar con --https."
    fi
    open_app_in_browser "$LOCAL_URL"
    exit 0
fi

# 4. Preparar entorno y migraciones SQLite
prepare_laravel_env

trap cleanup EXIT INT TERM

LAN_IP="$(get_lan_ip)"

# 5. Modo HTTPS opcional (cámara en celulares/tablets en la red local)
if [ "$ENABLE_HTTPS" -eq 1 ]; then
    if ! command -v python3 >/dev/null 2>&1; then
        err "Se requiere python3 para el modo --https. Ejecuta: ./run_labkeep_linux.sh --install-deps"
        exit 1
    fi
    generate_https_cert
    LABKEEP_TRUSTED_PROXY_SECRET="$(openssl rand -hex 24)"
    export LABKEEP_TRUSTED_PROXY_SECRET
fi

# 6. Iniciar servidor Laravel
info "Iniciando servidor Laravel en http://${HOST}:${PORT} ..."
php "$PROJECT_DIR/laravel-app/artisan" serve --host="$HOST" --port="$PORT" &
PHP_PID=$!

# Esperar a que responda el servidor (máx ~10 segundos)
for _ in $(seq 1 40); do
    if is_server_running; then
        break
    fi
    if ! kill -0 "$PHP_PID" >/dev/null 2>&1; then
        err "El servidor Laravel se detuvo inesperadamente."
        exit 1
    fi
    sleep 0.25
done

if [ "$ENABLE_HTTPS" -eq 1 ]; then
    python3 "$PROJECT_DIR/scripts/linux/https_proxy.py" \
        --listen-host "$HOST" \
        --listen-port "$HTTPS_PORT" \
        --target-host "127.0.0.1" \
        --target-port "$PORT" \
        --cert "$PROJECT_DIR/laravel-app/storage/certs/labkeep.crt" \
        --key "$PROJECT_DIR/laravel-app/storage/certs/labkeep.key" &
    PROXY_PID=$!
    sleep 0.4
    if kill -0 "$PROXY_PID" >/dev/null 2>&1; then
        ok "Proxy HTTPS activo para cámara en red Wi-Fi:"
        printf "        PC local (cámara sin advertencia): %s\n" "$LOCAL_URL"
        printf "        Celulares / red local (HTTPS):     https://%s:%s/\n" "$LAN_IP" "$HTTPS_PORT"
    else
        warn "No se pudo iniciar el proxy HTTPS en el puerto $HTTPS_PORT (continuando en HTTP)."
    fi
fi

# 7. Abrir en navegador en localhost (contexto seguro para cámara local)
open_app_in_browser "$LOCAL_URL"

# Mantener proceso activo hasta Ctrl+C
wait "$PHP_PID"
