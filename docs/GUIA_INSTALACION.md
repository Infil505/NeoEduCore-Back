# NeoEduCore — Guía de instalación y requisitos (backend + frontend)

Una sola guía para levantar el sistema completo en una máquina nueva. Cubre el cierre de la tarea **E11** del
checklist. El detalle de cada parte vive en su propio documento; aquí está el camino mínimo y a dónde ir si algo falla.

| Parte | Carpeta | Tecnología | Detalle |
|---|---|---|---|
| Backend (API) | `NeoEduCore/` | Laravel 12 · PHP 8.2+ · PostgreSQL | [`README.md`](../README.md) |
| Frontend | `NeoEduCoreFront/NeoEduCore2/` | React 19 · Vite · TypeScript · Ant Design | `README.md` de esa carpeta y `docs/` |
| Producción | — | DigitalOcean + Coolify + PostgreSQL | [`DEPLOY_COOLIFY.md`](DEPLOY_COOLIFY.md) |

Estructura esperada (la usan varios scripts, no la cambies):

```text
Proyecto backend/
├── NeoEduCore/                  ← backend (Laravel + docker-compose.yml)
└── NeoEduCoreFront/
    └── NeoEduCore2/             ← frontend (React + Vite)
```

---

## 1. Requisitos

### Camino A — con Docker (el más corto, recomendado para probar)

| Requisito | Versión | Para qué |
|---|---|---|
| Docker Desktop (o Docker Engine + Compose v2) | reciente, **encendido** | Levanta API, WebSocket, cola y PostgreSQL 16 |
| Node.js + npm | **20 o superior** (probado con 24) | Frontend |
| Un `NeoEduCore/.env` con `APP_KEY` | — | Es lo único que Docker lee de ese archivo (más `OPENAI_API_KEY`, si existe) |

No hace falta instalar PHP, Composer ni PostgreSQL.

### Camino B — sin Docker (desarrollo del backend)

| Requisito | Versión |
|---|---|
| PHP | **8.2 o superior** (probado con 8.4) con extensiones `pgsql`, `pdo_pgsql`, `mbstring`, `xml`, `curl`, `zip`, `gd` |
| Composer | 2 o superior |
| PostgreSQL | **14 o superior** (la suite de tests corre contra PostgreSQL real; se usa 16/17) |
| Node.js + npm | 20 o superior (frontend; en el backend solo es opcional, para validar diagramas Mermaid) |

Comprobar antes de empezar:

```bash
php -v && composer check-platform-reqs     # PHP y extensiones
psql --version                              # PostgreSQL
node -v && npm -v                           # Node (>= 20)
docker info                                 # solo camino A: debe responder, no dar error de conexión
```

### Servicios externos (opcionales en local, obligatorios en producción)

| Servicio | Variable | Sin él… |
|---|---|---|
| OpenAI | `OPENAI_API_KEY` | El tutor y las recomendaciones de IA no responden; el resto del sistema funciona |
| Resend (correo) | `MAIL_MAILER=resend` + `RESEND_KEY` + `MAIL_FROM_ADDRESS` | En local usa `MAIL_MAILER=log`: el correo queda en el log. **No existe SMTP** |

---

## 2. Camino A — todo en local con Docker

### 2.1 Backend

```powershell
cd NeoEduCore
cp .env.example .env                      # si no existe
php artisan key:generate --show           # sin PHP: genera cualquier base64 de 32 bytes con el prefijo base64: y pégalo en APP_KEY
```

El backend solo acepta peticiones de los orígenes de `FRONTEND_URL` (CORS) y Vite usa el 5173:

```powershell
$env:FRONTEND_URL="http://localhost:5173,http://127.0.0.1:5173"     # PowerShell
docker compose up --build -d
docker compose exec -T app php artisan migrate --force              # solo la primera vez
docker compose exec -T app php artisan db:seed --class=TallerAulaSeeder --force
curl http://127.0.0.1:8100/up                                         # debe responder 200 y «OK»
```

Servicios que levanta: `app` (API, **8100**), `websocket` (Reverb, **8180**), `queue` (cola) y `db` (PostgreSQL 16 local).
**No usa la base remota del `.env`.** El seeder `TallerAulaSeeder` **vacía la base antes de sembrar**: es seguro aquí
porque la base es la del contenedor; nunca lo ejecutes contra una base real.

> El servicio `queue` del `docker-compose.yml` solo procesa la cola. Para que se cierren solos los exámenes
> por fecha y se entreguen los intentos vencidos (`exams:cerrar-intentos-vencidos`) hay que lanzar además el
> scheduler: `docker compose exec -d queue php artisan schedule:work`. En producción lo arranca el Worker por sí solo.

### 2.2 Frontend

```powershell
cd NeoEduCoreFront/NeoEduCore2
npm install
cp .env.example .env.local
```

Contenido de `.env.local` para el backend local:

```ini
VITE_API_BASE_URL=http://127.0.0.1:8100/api
VITE_BACKEND_URL=http://127.0.0.1:8100
VITE_APP_NAME=NeoEduCore
VITE_NODE_ENV=development
VITE_REVERB_APP_KEY=local-dev-key
VITE_REVERB_HOST=localhost
VITE_REVERB_PORT=8180
VITE_REVERB_SCHEME=http
```

```powershell
npm run dev -- --port 5173 --strictPort      # abre http://localhost:5173
```

Usa **siempre el puerto 5173** (`--strictPort` falla en vez de cambiarlo): si Vite salta a otro puerto, el login falla por CORS.

Cuentas del taller (contraseña de todas: `Taller2026`): `direccion@nuevaesperanza.ed.cr` (admin),
`rodrigo.pineda@nuevaesperanza.ed.cr` (docente), `ariana.solis@nuevaesperanza.ed.cr` (estudiante). Lista completa en
[`TALLER_AULA.md`](TALLER_AULA.md).

---

## 3. Camino B — backend sin Docker

```bash
cd NeoEduCore
composer install
cp .env.example .env
php artisan key:generate
# Crear la base en PostgreSQL y ajustar en .env: DB_DATABASE, DB_USERNAME, DB_PASSWORD, DB_HOST, DB_PORT
php artisan migrate --seed
php artisan serve                      # API en http://127.0.0.1:8000
```

En otra terminal, la cola (correos, carga masiva, recomendaciones y respuestas del tutor):

```bash
php artisan queue:work
```

Opcionales:

```bash
php artisan schedule:work              # abre/cierra exámenes por fecha y entrega los intentos vencidos
php artisan reverb:start               # aviso en vivo de «examen activado» (sin él, el alumno lo ve al recargar)
```

Con este camino el frontend usa los valores por defecto de `.env.example` (`http://127.0.0.1:8000`) y
`FRONTEND_URL` del backend debe incluir `http://localhost:5173`.

> La documentación OpenAPI **no se sirve por HTTP**: se genera como archivo con `php artisan openapi:generate`
> (queda en `storage/api-docs/`). Para verla: [`OPENAPI.md`](OPENAPI.md) (visor incluido: `python -m http.server 8200 -d docs/openapi`).

---

## 4. Comprobar que todo funciona

```bash
# Backend
curl http://127.0.0.1:8100/up                 # «OK»  (con `artisan serve`: puerto 8000)
php artisan test                              # toda la suite contra PostgreSQL real (una sola ejecución a la vez)
php artisan schema:check-drift                # el esquema coincide con las migraciones

# Frontend
npm run build                                 # revisa tipos y compila
npm test                                      # pruebas unitarias (Vitest)
```

Después, entrar en `http://localhost:5173` con una cuenta del taller.

> ⚠️ No lances dos `php artisan test` a la vez: comparten la misma base de pruebas y chocan por unicidad
> (códigos de institución, correos). Es el único falso fallo conocido de la suite.

---

## 5. Problemas frecuentes

| Síntoma | Causa y solución |
|---|---|
| `failed to connect to the docker API` | Docker Desktop apagado: ábrelo y espera a *Running* |
| Login con error de red / CORS | `FRONTEND_URL` no incluye el origen del frontend; defínelo y repite `docker compose up -d` |
| `Falta APP_KEY` al levantar | Pon un `APP_KEY=base64:…` en `NeoEduCore/.env` |
| `ext-gd is missing` en `composer install` | Activa `extension=gd` en el `php.ini` activo (`php --ini`); ver `README.md` |
| Los correos no llegan | Esperado en local (`MAIL_MAILER=log`): el contenido queda en el log |
| El asistente de IA no responde | Falta `OPENAI_API_KEY` o el estudiante agotó sus 5 consultas del día (`OPENAI_TUTOR_DAILY_LIMIT`) |
| Un intento vencido no se entrega solo | No corre el scheduler (`schedule:work`) |
| `Port 5173 is in use` | Cierra el proceso que lo ocupa (`netstat -ano | findstr :5173`) |
| Pantalla en blanco tras editar `.env.local` | Vite lee las variables al arrancar: reinícialo |

---

## 6. Producción

Se despliega en **tres instancias de la misma imagen** (App, WebSocket, Worker) en DigitalOcean + Coolify, con
PostgreSQL gestionado. Variables de ejemplo por instancia en `deploy/coolify/*.env.example`; pasos, puertos,
healthchecks y variables obligatorias (`CACHE_STORE`, `QUEUE_CONNECTION=database`, `TRUSTED_PROXIES`,
`SANCTUM_TOKEN_EXPIRATION_MINUTES`, `SANCTUM_TOKEN_INACTIVITY_MINUTES`, `RESEND_KEY`, `REVERB_*`) en
[`DEPLOY_COOLIFY.md`](DEPLOY_COOLIFY.md).

Frontend en producción: `npm run build` genera `dist/` (estático). Las variables `VITE_*` se fijan **al compilar**;
en producción `VITE_REVERB_HOST` es el dominio público del WebSocket, `VITE_REVERB_PORT=443` y `VITE_REVERB_SCHEME=https`.
La `REVERB_APP_SECRET` **nunca** va en el frontend.

Guía completa del frontend (Coolify, reescritura SPA, CORS): `NeoEduCoreFront/NeoEduCore2/docs/04-despliegue.md`.

## Versión de PHP (seguridad)

Usa un PHP con el parche de **PHP2Shell** (CVE-2026-109618/109619): **8.2.35, 8.3.36, 8.4.27, 8.5.12 o superiores**. La imagen de
producción ya lo exige y el test `ImagenDeProduccionTest › el php en ejecucion tiene el parche de php2shell` falla si el PHP de
la máquina que corre la suite es más viejo. En Windows con PHP descargado a mano (`C:\php`): bajar el ZIP *NTS x64* de
windows.php.net, comprobar su SHA-256, hacer copia de la carpeta actual y extraerlo encima **sin sobrescribir `php.ini`**.
