# CLAUDE.md — Pasanaku

## Qué es esta app

Pasanaku es una aplicación web en español para gestionar grupos de ahorro rotativo (ROSCA boliviana). El administrador crea pasanakus, agrega participantes, define el orden de entrega mediante drag & drop, registra pagos por ronda y marca a quién se le entregó el pozo. Soporta múltiples pasanakus activos simultáneamente.

## Stack

| Componente | Versión / Decisión |
|---|---|
| Backend | PHP 8.3 |
| Base de datos | MySQL 8 |
| Frontend | Bootstrap 5.3 + Bootstrap Icons 1.11 |
| Drag & drop | SortableJS 1.15 (CDN) |
| Fuente | Plus Jakarta Sans (Google Fonts) |
| Hosting | Shared hosting (Apache / cPanel) |
| Idioma UI | Español completo |

## Estructura del Proyecto

```
pasanaku/
├── index.php               # Entry point / router (?page=X&action=Y)
├── manifest.json           # Web app manifest (install on Android); relative paths only
├── config/
│   └── database.php        # PDO connection (DB_HOST/DB_NAME/DB_USER/DB_PASS env vars)
├── controllers/
│   ├── AuthController.php
│   ├── DashboardController.php
│   ├── PasanakuController.php  # CRUD + AJAX: togglePago, reordenar, registrarEntrega
│   ├── PersonaController.php
│   └── AdminController.php     # Perfil + Historial
├── models/
│   ├── Admin.php
│   ├── Persona.php
│   ├── Pasanaku.php
│   ├── Participante.php
│   ├── Pago.php
│   └── Entrega.php
├── views/
│   ├── layout/
│   │   ├── head.php        # <head> shared by login + app shell
│   │   ├── helpers.php     # e(), formatBs, avatar, fechas, estadoPasanaku, emptyState, sheetOpen/HeadEnd/Close
│   │   ├── header.php      # Shell: sidebar (≥992), topbar, tab bar + FAB (<992), flash→toasts
│   │   └── footer.php      # Scripts (SortableJS, app.js)
│   ├── auth/
│   │   └── login.php
│   ├── dashboard/
│   │   └── index.php
│   ├── pasanaku/
│   │   ├── _form.php       # Shared create/edit form
│   │   ├── create.php
│   │   ├── edit.php
│   │   └── detail.php      # 3 columns on desktop; segmented panels on phones
│   ├── personas/
│   │   └── index.php
│   ├── historial/
│   │   ├── index.php
│   │   └── detail.php      # Read-only, one collapsible card per round
│   └── admin/
│       └── perfil.php
├── assets/
│   ├── css/
│   │   └── app.css         # Design system (CSS variables, all components)
│   ├── js/
│   │   └── app.js          # Sheets, toasts, segmented panels, AJAX (pagos/entrega/orden), personas search
│   └── icons/              # App icons (any + maskable, 192/512)
├── tests/e2e/              # Playwright (dev-only): npm install && npx playwright test
└── sql/
    ├── schema.sql           # CREATE TABLE (IF NOT EXISTS)
    └── seed.sql             # Datos de prueba
```

## Convenciones Clave

- **Routing:** `index.php` recibe todos los requests via `?page=X&action=Y`. Sin mod_rewrite.
- **Autenticación:** `$_SESSION['admin_id']` — todas las páginas excepto login la verifican.
- **Contraseñas:** `password_hash()` / `password_verify()` con `PASSWORD_BCRYPT`.
- **BD:** PDO con prepared statements en todos los queries.
- **Drag & drop:** SortableJS — al soltar llama AJAX a `?page=pasanaku&action=reordenar`.
- **Toggle pagos:** AJAX a `?page=pasanaku&action=togglePago` (JSON response).
- **Entrega:** AJAX a `?page=pasanaku&action=registrarEntrega` (JSON response).
- **Idioma:** UI completamente en español.
- **Colores:** Primario `#2E7D32` (verde), Acento `#F59E0B` (ámbar/dorado).
- **Font:** Plus Jakarta Sans via Google Fonts CDN.

## Diseño (Modern UI refresh, mobile-first)

Basado en el handoff de Claude Design `Pasanaku-project.zip` (Pasanaku.html). Breakpoints: 600px (tablet), 992px (sidebar).
- Teléfono: tab bar inferior (Inicio · Personas · Historial · Perfil), FAB "Nuevo pasanaku", topbar compacto. Desktop: sidebar clara 256px.
- Detalle en teléfono: control segmentado Participantes | Pagos | Entrega; el panel elegido viaja en `?tab=` (y en los chips de ronda).
- Modales = "sheets" propios (`.sheet-overlay`, `openModal/closeModal` en app.js, `sheetOpen()` en helpers.php): hoja inferior en teléfono, diálogo centrado en desktop. No se usa el JS de Bootstrap.
- Flash messages se muestran como toasts (`.toasts` en header.php).

### Notas de implementación
- Clases que chocan con Bootstrap llevan prefijo `pk-` (`pk-btn`, `pk-card`, `pk-progress`, `pk-alert`, `pk-toast`). Bootstrap CSS sigue cargado solo como reset.
- Views fijan `$pageTitle` (texto crudo, se escapa una vez en head.php), `$backUrl`, `$crumb`, `$hideTabbar`, `$topAction` (`modal` → icono en teléfono; `fab` → botón flotante).
- Ronda "en curso" = primera ronda sin entrega (`Pasanaku::progreso()`), usada por dashboard y detalle; es también la ronda por defecto del detalle. `getRondaActual()` (por pagos) ya no la decide.
- Marcar pagado abre la hoja "Registrar pago" (fecha); desmarcar es inmediato. `syncPaymentUI()` en app.js actualiza todo lo que depende del conteo (fila, contadores, totales, barras, chip de estado, botón/hint de entrega).
- Reordenar solo por el handle (`.handle`); tras guardar se recarga la página.
- Instalar app: la tarjeta de Perfil está `hidden` hasta que Chrome en Android dispara `beforeinstallprompt`; el toast sale en `appinstalled`, no al aceptar. No hay service worker (Chrome ya no lo exige). El manifest se enlaza con `crossorigin="use-credentials"` porque algunos hostings piden una cookie para servir cualquier archivo.
- Tests e2e: `instalar.spec.js` no usa la BD; los demás specs comparten las filas `E2E …` y no pueden correr en paralelo entre sí.
- Tests e2e: fixtures `E2E …` insertados/borrados directo en MySQL (`tests/e2e/db.js`, override con `PK_MYSQL`/`PK_BASE_URL`).

## Credenciales de Seed

- Email: `admin@pasanaku.com`
- Contraseña: `admin123`

## Configuración de Base de Datos

### Docker local (docker-compose-lamp)
- Host: `lamp-mysql8`
- DB: `pasanaku`
- User: `docker` / Pass: `docker`

### Shared hosting / producción
Editar `config/database.php` o configurar variables de entorno `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.

## Setup Inicial

```bash
# 1. Crear la base de datos
mysql -u root -p -e "CREATE DATABASE pasanaku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Importar schema
mysql -u user -p pasanaku < sql/schema.sql

# 3. Importar datos de prueba
mysql -u user -p pasanaku < sql/seed.sql
```

## Restricciones Importantes

- **Sin mod_rewrite** — router funciona con query strings simples
- **Sin Composer** — librerías externas via CDN
- **SortableJS via CDN** — no bundler, no npm
- **Bootstrap 5 via CDN**
- Turno eliminado = `activo = 0` en `pasanaku_participantes`, sin redistribución
- El admin cierra manualmente el pasanaku; no hay cierre automático

## Inventario de Características

| Característica | Estado |
|---|---|
| Login / Sesión PHP | ✅ built |
| Perfil admin (editar email/contraseña) | ✅ built |
| Dashboard con tarjetas resumen | ✅ built |
| Gestión de Personas (CRUD global) | ✅ built |
| Crear / Editar Pasanaku | ✅ built |
| Detalle del Pasanaku | ✅ built |
| Drag & drop de orden de participantes | ✅ built |
| Registro de pagos por ronda (toggle AJAX) | ✅ built |
| Registro de entrega del pozo | ✅ built |
| Eliminar participante (turno saltado) | ✅ built |
| Cierre manual del pasanaku | ✅ built |
| Historial de pasanakus finalizados | ✅ built |
| Notas por ronda (capturadas al registrar entrega) | ✅ built |
| Seed de datos de prueba | ✅ built |
| Modern UI refresh (mobile-first) | ✅ built |
| Instalar app (Android, desde Perfil) | ✅ built |
