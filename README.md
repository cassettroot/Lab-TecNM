# LabKeep - Sistema de Inventario de Laboratorio

Aplicacion web de codigo abierto para la gestion de inventario de laboratorios quimicos, oficina y sistemas (ITMA II). Migrada a **Laravel (PHP 8.3)** en el backend conservando compatibilidad total con SQLite y con una interfaz SPA rediseñada bajo un sistema técnico limpio (modo oscuro Technical Obsidian y modo claro Lab Cleanroom), incluyendo el **Generador de Etiquetas SGA** integrado (`#/sga-labels`).

## Captura

El sistema permite administrar tres tipos de elementos:

1. **Sustancias Quimicas** — reactivos con formula, numero CAS, caducidad, pictogramas de riesgo, generador de etiquetas SGA con PubChem, etc.
2. **Materiales Quimicos / Bienes** — vidrieria, instrumental y equipos de laboratorio, oficina o sistemas.
3. **Materiales Didacticos** — modelos, carteles, recursos educativos.

Cada elemento puede incluir fotografia, codigo QR unico, PDF asociado y enlaces externos.

## Arquitectura (Laravel + SPA Modular)

```
run_laravel.bat               Arranque rapido en Windows con Laravel
run_labkeep_linux.sh          Ejecutable para Debian, Linux Mint y Ubuntu (con soporte de camara)
scripts/linux/https_proxy.py  Proxy HTTPS local para habilitar camara/QR en red Wi-Fi desde Linux
docs/EJECUTABLE_LINUX.md      Documentacion detallada de instalacion, camara y ejecucion en Linux
database/                     Bases de datos SQLite por espacio
  inventario.db               Base de datos principal (Química + usuarios/dispositivos)
  oficina.db                  Base de datos de Oficina
  sistemas.db                 Base de datos de Sistemas
laravel-app/
  artisan                     CLI (`serve`, `migrate`, `db:optimize`, `health`, `route:list`, `view:clear`)
  composer.json               Manifiesto del proyecto Laravel
  .env                        Configuracion de entorno, `APP_CIPHER_KEY` y rutas SQLite
  server.php                  Router de desarrollo y servicio seguro de assets en static/
  public/index.php            Punto de entrada HTTP
  config/                     Configuracion de aplicacion y bases SQLite
  database/migrations/        Migracion formal del esquema de LabKeep e índices
  routes/
    api.php                   Endpoints REST `/api/*` (incluye `/api/health`)
    web.php                   Rutas web Blade (`/` y `/waiting_room.html`)
  resources/views/            Vistas HTML en Blade (`layouts/app`, `parciales/*`, `sala-espera`)
  app/
    Http/Middleware/          Seguridad de red local, verificación de `X-App-Token`, CSP y CORS
    Http/Controllers/Api/     Controladores REST organizados por sección:
      Inventario/             SustanciaController, MaterialQuimicoController, MaterialDidacticoController,
                              EquipoController, ChequeoInventarioController
      Operaciones/            PrestamoController, HistorialController, ConsultaController, SolicitudCambioController
      Sistema/                AutenticacionController, RespaldoController, HerramientasController
    Services/                 DatabaseService, InventoryRepository, FileUploadService,
                              RateLimiterService, ChangeRequestService, HistoryLogger,
                              QrService, BackupService, XlsxWriter
static/                       Assets SPA organizados en español por sección:
  css/estilos.css             Sistema de diseño (Obsidian / Cleanroom + paletas por espacio)
  js/nucleo/                  estado.js, utilidades.js, principal.js (enrutador y sync)
  js/componentes/             interfaz.js, autenticacion.js, modales.js, camara.js, escaner-qr.js, exportar.js
  js/vistas/
    panel/                    panel.js
    inventario/               sustancias.js, almacen.js, materiales.js, didacticos.js,
                              equipos.js, detalle.js, chequeo-inventario.js
    operaciones/              escanear-qr.js, prestamos.js, historial.js, etiquetas-sga.js
    sistema/                  notificaciones.js, configuracion.js, usuarios.js, cuenta.js, respaldos.js
  js/consulta/                Centro de Consulta (`datos/*`, `secciones.js`, `principal.js`)
  fonts/, img/, vendor/, uploads/
```

### Seguridad, Escalabilidad y Mantenimiento

- **Autenticación y cabeceras endurecidas**:
  - `X-User` solo se acepta acompañado de `X-App-Token` validado por tiempo constante (`hash_equals`) y verificado contra cuentas activas en SQLite (sin suplantación de `X-User-Role`).
  - Regeneración de ID de sesión en `login` y `logout` (`session_regenerate_id`), cookies `HttpOnly` + `SameSite=Lax`.
  - Protección contra fuerza bruta en `/api/auth/login` mediante `RateLimiterService` (máximo 8 intentos por 5 minutos -> HTTP `429`).
  - Cabeceras `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `X-Permitted-Cross-Domain-Policies: none` y `Cache-Control: no-store` en `/api/*`.
- **Validación estricta de cargas (`FileUploadService`)**:
  - Verificación real de *magic bytes* con `finfo` (`jpg`, `png`, `webp`, `gif` hasta 10 MB; `%PDF-` / `application/pdf` hasta 20 MB; cabecera `SQLite format 3` hasta 50 MB) y nombres aleatorios criptográficos.
- **Base de datos y arquitectura limpia**:
  - Pool de conexiones `PDO` por petición con `PRAGMA journal_mode = WAL`, `busy_timeout = 5000`, `temp_store = MEMORY` e índices automáticos sobre columnas de búsqueda frecuente.
  - Capa unificada `InventoryRepository` compartida entre controladores REST y `ChangeRequestService` sin SQL duplicado.
  - Búsqueda QR optimizada mediante consultas SQL indexadas y shell frontend modularizado en `static/js/components/shell.js` sin JavaScript inline.

### Requisitos

- PHP 8.2 o superior con extensiones `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `zip` y `gd` (incluido portable en `.php/`).
- Navegador web moderno (Chrome, Firefox, Edge).

### Inicio Rapido con Laravel y Mantenimiento CLI

#### Opcion 1: Windows (doble clic)
Ejecutar `run_laravel.bat`. Detecta `.php\php.exe` o `php` del sistema e inicia el servidor Laravel en `http://127.0.0.1:5000`.

#### Opcion 2: Linux (Debian, Linux Mint y Ubuntu con acceso a camara)
```bash
chmod +x run_labkeep_linux.sh scripts/linux/https_proxy.py
./run_labkeep_linux.sh --install-deps      # Solo la primera vez (PHP + permisos de camara)
./run_labkeep_linux.sh --install-desktop   # Opcional: crea acceso directo en Escritorio y Menu
./run_labkeep_linux.sh                     # Inicia LabKeep con camara en http://localhost:5000
./run_labkeep_linux.sh --https             # Habilita ademas HTTPS (5443) para camara en celulares Wi-Fi
```
Consulta la guia completa de funcionamiento, permisos de camara (grupo `video`, Snap/Flatpak) y opciones en `docs/EJECUTABLE_LINUX.md`.

#### Opcion 3: Terminal y Comandos de Servidor
```bash
# Iniciar servidor
.\.php\php.exe laravel-app\artisan serve --host=0.0.0.0 --port=5000

# Inicializar/verificar tablas e índices SQLite
.\.php\php.exe laravel-app\artisan migrate

# Optimizar SQLite (índices, PRAGMA optimize, WAL checkpoint)
.\.php\php.exe laravel-app\artisan db:optimize

# Diagnóstico de salud de servidor y bases de datos (CLI y HTTP)
.\.php\php.exe laravel-app\artisan health
```

El servidor se iniciara en `http://127.0.0.1:5000` (y en tu IP local de red Wi-Fi), exponiendo además el endpoint de monitoreo `GET /api/health`.

### Backend (Laravel / SQLite)

- API RESTful con autenticacion por sesion y soporte multi-inventario (`X-Inventory-Id`).
- Bases de datos SQLite locales (`inventario.db`, `oficina.db`, `sistemas.db`) compartidas con la gestion de usuarios y aprobacion de dispositivos en red local.
- Auditoria automatica: cada creacion, edicion o eliminacion se registra en `change_history` con responsable, campo modificado, valor anterior y valor nuevo.
- Generacion nativa de codigos QR en PNG (`QrEncoder` + GD) y exportacion Excel nativa (`XlsxWriter`).
- Subida de fotos y documentos PDF.

### Frontend (Blade + SPA)

- Plantillas Blade (`layouts/app`, `partials/*`, `waiting-room`) con enrutamiento SPA por `hash` (`#/substances`, `#/sga-labels`, `#/history`, etc.).
- Librerias locales offline en `static/vendor/` (Tailwind CSS, Lucide Icons, ExcelJS, SheetJS, Html5Qrcode, QRCode, html2pdf).
- Diseno tecnico limpio de alto contraste en modo oscuro (Technical Obsidian) y modo claro (Lab Cleanroom).
- Generador de Etiquetas SGA integrado (`#/sga-labels`) con consulta a PubChem y exportacion `.xlsx`.
- Fichas imprimibles con estilos `@media print`.


### Credenciales por defecto

- **Usuario:** `admin`
- **Contrasena:** `admin123`

## Uso

1. Iniciar sesion con las credenciales por defecto.
2. En el panel de control se ven las estadisticas del inventario y alertas de sustancias proximas a caducar.
3. Navegar por las secciones: Sustancias, Materiales Quimicos, Materiales Didacticos.
4. Cada listado permite buscar, filtrar, crear, editar y eliminar elementos.
5. Desde la vista detalle se puede imprimir una ficha o exportar el listado completo a Excel.
6. El modulo de escaneo QR permite buscar un elemento por su codigo QR.
7. El historial de auditoria muestra todos los cambios realizados en el sistema.

## API REST

| Metodo | Ruta | Descripcion |
|--------|------|-------------|
| GET | `/api/substances` | Listar sustancias (con filtros) |
| GET | `/api/substances/<id>` | Detalle de una sustancia |
| POST | `/api/substances` | Crear sustancia |
| PUT | `/api/substances/<id>` | Actualizar sustancia |
| DELETE | `/api/substances/<id>` | Eliminar sustancia |
| GET | `/api/chemical-materials` | Listar materiales quimicos |
| GET | `/api/chemical-materials/<id>` | Detalle de material quimico |
| POST | `/api/chemical-materials` | Crear material quimico |
| PUT | `/api/chemical-materials/<id>` | Actualizar material quimico |
| DELETE | `/api/chemical-materials/<id>` | Eliminar material quimico |
| GET | `/api/didactic-materials` | Listar materiales didacticos |
| GET | `/api/didactic-materials/<id>` | Detalle de material didactico |
| POST | `/api/didactic-materials` | Crear material didactico |
| PUT | `/api/didactic-materials/<id>` | Actualizar material didactico |
| DELETE | `/api/didactic-materials/<id>` | Eliminar material didactico |
| POST | `/api/upload-photo` | Subir foto (archivo o Base64) |
| POST | `/api/upload-pdf` | Subir PDF |
| POST | `/api/scan-qr` | Buscar elemento por codigo QR |
| GET | `/api/history` | Historial de cambios (con filtros por fecha, modulo, accion) |
| POST | `/api/auth/login` | Iniciar sesion |
| POST | `/api/auth/register` | Registrar nuevo usuario |
| POST | `/api/auth/logout` | Cerrar sesion |
| GET | `/api/auth/status` | Verificar estado de la sesion |

## Funcionalidades destacadas

- **Codigos QR unicos** por elemento, generados al crearse. Escaneables con camara o busqueda manual.
- **Alertas de caducidad** en el dashboard: muestra conteo de sustancias vencidas y por vencer (30 dias).
- **Vista alterna** de cuadricula o lista para sustancias quimicas.
- **Exportacion a Excel** con tabla nativa de Excel, filtros por columna, encabezado institucional, filas alternadas y paneles congelados.
- **Historial completo de auditoria** con detalle de quien realizo cada cambio, cuando, y los valores anteriores y nuevos.
- **Fichas imprimibles** desde la vista detalle, con diseno optimizado para papel.
- **Busqueda por similitud** de ubicacion y estado fisico al visualizar un elemento.
- **Captura de fotos** desde la camara web integrada en el formulario.
- **Subida de PDFs** asociados a sustancias (fichas de seguridad, protocolos).

## Licencia

Proyecto academico desarrollado para el laboratorio del ITMA II.
