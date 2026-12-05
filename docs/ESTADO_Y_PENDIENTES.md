# NeoEduCore — Estado del proyecto y pendientes
**Última actualización:** 8 de octubre de 2026  
**Rama activa:** Darwin  
**Tests:** 818 pasando / 0 fallando  
**Endpoints:** 136 documentados en OpenAPI (`php artisan openapi:generate`; incluye `POST /api/broadcasting/auth`, desde el 08/10)  
**Cifras vigentes tras los ajustes registrados abajo** («Ajustes posteriores al 08/10/2026»): 1226 tests, todos pasan (6719 aserciones) y 152 endpoints. Las cifras de arriba se conservan como registro del 08/10.

> ☑️ **Control de avance:** todo lo abierto de este documento está resumido como checklist
> marcable en [`CHECKLIST_PENDIENTES.md`](CHECKLIST_PENDIENTES.md). Al cerrar algo, marcarlo
> allí y actualizar aquí la sección correspondiente.

> ### Qué cambió el 13/09/2026
>
> Diez tareas cerradas en una sesión, incluidas **las ocho decisiones** que bloqueaban al
> resto. De 375 tests y 117 endpoints se pasó a **422 y 122**, con **cuatro migraciones
> nuevas ya aplicadas** en la base remota.
>
> | | Qué se decidió | Dónde está |
> |---|---|---|
> | **B1** | Reportes también en XLSX, con el dataset compartido con el CSV | [§2 Reportes](#-reportes) |
> | **S4** | Inyección de fórmulas en los exportados: confirmada y corregida | [§2 Reportes](#-reportes) |
> | **D1** | La IA de las recomendaciones se difiere a la cola, disparada **al consultar resultados** | [§2 Recomendaciones IA](#-recomendaciones-ia) |
> | **D2** | Se añaden tema, indicador y dificultad a los ítems, y materia a los recursos | [§2 Metadatos curriculares](#-metadatos-curriculares-y-dominio-por-tema) |
> | **D4** | El aviso de IA viaja en la respuesta (`ai_notice`), no lo pone el frontend | [§2 Aviso de IA e incidencias](#-aviso-de-ia-e-incidencias-del-tutor) |
> | **D5** | Tabla de incidencias + métrica de plataforma para el superadmin | [§2 Aviso de IA e incidencias](#-aviso-de-ia-e-incidencias-del-tutor) |
> | **D3** | Caducidad por **inactividad** (60 min), no por expiración absoluta | §9.3 |
> | **D6** | El reset del admin sigue sin activar, pero la respuesta lo advierte | §8 |
> | **D7** | `max_attempts` se queda visible al alumno: confirma «intento 2 de 3» | — |
> | **D8** | RLS formalizado en migración: 26 tablas, y el volcado ya no lo pierde | §5 |
>
> **El patrón de las cuatro decisiones fue el mismo: construir lo prometido en vez de
> recortar la promesa.** Es lo contrario de lo que venía haciéndose —ver la nota nueva en
> la cabecera de `ANALISIS_MODELO_DATOS_TFG.md`— y tiene una consecuencia que conviene no
> perder de vista: **el sistema depende ahora del worker de cola**. Sin `queue:work`
> (P1) ningún alumno pasa de las recomendaciones de plantilla.
> Desde O6 (03/10/2026) tampoco sale **ningún correo de recuperación ni de activación**:
> `/password/forgot` solo encola `EnviarEnlaceRecuperacion`, y el token se crea en el worker.
>
> **Ya no queda ninguna decisión bloqueante abierta:** D1–D8 están todas cerradas. Lo siguiente es S1 (revisión de seguridad por rol) y P1–P2 (despliegue), en ese orden.

> ### Qué cambió el 08/10/2026
>
> | | Qué se hizo | Dónde está |
> |---|---|---|
> | **WebSocket** | Al activar un examen, el alumnado que puede verlo lo recibe **en vivo, sin recargar** (Laravel Reverb) | [§2 Aviso en vivo](#-aviso-en-vivo-del-examen-activado-websocket) |
> | **Calendario** | Activar un examen lo pone solo en el calendario de cada aula destino | [§2 Calendario](#-calendario) |
> | **Enlaces de apoyo** | El docente deja hasta 5 enlaces (vídeo o texto) en el examen y el tutor los usa al recomendar | [§2 Enlaces de apoyo](#-enlaces-de-apoyo-del-examen-y-enlaces-vivos) |
> | **Enlaces vivos** | El tutor comprueba que un enlace responde antes de entregarlo; si necesita un vídeo y no hay, lo busca en el catálogo **del grado del alumno** | ídem |
> | **Tokens** | Prompts del tutor recortados y topes de coste más bajos | [§2 Tutor IA](#-tutor-ia-conversacional) |
>
> Suite en **818 tests**. Una migración nueva (`exams.support_resources`), ya aplicada en la
> base remota, y `schema:check-drift` sin diferencias.
>
> **En desarrollo hay un proceso más que levantar: `php artisan reverb:start`** (además de
> `queue:work`). **En producción** Reverb es su propia instancia (recurso WebSocket, junto a App y
> Worker; `DEPLOY_COOLIFY.md` §3b). En ningún caso es imprescindible: sin él nada se rompe, el aviso en
> vivo se pierde y el alumno ve el examen al recargar o en su notificación.
>
> ⚠️ **`composer.lock` cambió bastante.** Instalar Reverb obligó a resolver una desincronización
> previa (`phpoffice/phpspreadsheet` estaba bloqueado en 2.4.4 aunque `composer.json` pedía
> ^5.4): subió a 5.10.0 y `laravel/framework` pasó de 12.24 a **12.56**, con otras
> dependencias menores. La suite completa pasa, pero conviene revisar el diff del lock antes
> de desplegar.

> ### Ajustes posteriores al 08/10/2026 (registro: 10/10 → 25/11/2026)
>
> Este bloque **añade** lo que cambió después de la última actualización de este documento; nada de lo
> anterior se retira. Las fechas son las de cada cambio en el repositorio (el encabezado no se toca).
> Estado verificado al cierre: **1226 tests, todos pasan (6719 aserciones)**, **152 endpoints** en el OpenAPI (`php artisan openapi:generate`:
> «152 endpoints documentados en 22 módulos») y esquema sin diferencias con las migraciones.
>
> | Fecha | Qué cambió | Dónde está |
> |---|---|---|
> | 10/10 | **12 índices de listado** (`2026_10_10_000001_add_listing_indexes`): exámenes, calendario, recursos, progreso, recomendaciones, personal y matrículas abiertas | [§4 Sesión 10/10–25/11](#sesión-1010--25112026--ajustes-de-cierre) |
> | 10–12/10 | `GET /api/users/directory` (admin): todo lo de «Usuarios y roles» en **una** petición; `GET /api/students/me/attempts` sin N+1 (examen unido, materia del catálogo cacheado) | §6 |
> | 11/10 | **Tope diario de IA**: tutor 5 consultas/día por estudiante (`OPENAI_TUTOR_DAILY_LIMIT`, día en `America/Costa_Rica`) y 30 usos/día por docente o admin (`OPENAI_DOCENTE_DAILY_LIMIT`); `GET /ai/tutor/quota` y `GET /ai/staff/quota` | [§2 Tutor IA](#-tutor-ia-conversacional) · §6 |
> | 11/10 | **Asistente del docente** `POST /ai/teacher/chat` (conversa sobre los resultados de su clase) y **plan completo** `POST /ai/plan`; `ai_recommendations.audience` (`student`\|`teacher`) | §6 |
> | 11/10 | **Análisis del examen redactado por IA y guardado**: tabla `exam_analysis_narratives` (una lectura por examen, con huella y contador `ai_generations`); «Redactar con IA» se limita a `OPENAI_ANALYSIS_AI_PER_EXAM` (2) por examen | §2 Reportes |
> | 11/10 | **Verificación de la clave del examen** (`VerificadorDeClave`): el tutor comprueba si la respuesta que marcó el docente es correcta (`correcta`/`incorrecta`/`dudosa`; ante la duda se calla). El veredicto se guarda en `questions.key_check_*` y no se repite mientras la pregunta no cambie (`OPENAI_VERIFICAR_CLAVE`) | §2 Tutor IA |
> | 11/10 | `ai_recommendations.subject_id` pasó de `SET NULL` a `ON DELETE CASCADE` | migración `2026_10_11_000001` |
> | 11/10 | **Tres instancias en producción** (App, WebSocket, Worker: misma imagen, distinto `CONTAINER_ROLE`), `docker-compose.yml` para local y puerto de Reverb 8180; app y worker publican por `REVERB_PUBLISH_*` | `DEPLOY_COOLIFY.md` §3b · §11 |
> | 11/10 | `GET /up` responde el texto `OK` sin tocar la base (healthcheck de Coolify) | `SaludTest` |
> | 12/10 | **Fuga de memoria bajo Octane corregida** (`RegistraPeticionesLentas`): registraba un oyente de consultas por petición y el worker moría con 500 al agotar los 128 MB. Ahora un único oyente por despachador | `INFORME_PRUEBAS_CARGA_OCT_2026.md` |
> | 12/10 | `PATCH /institution-admins/{id}/reset-password` acepta `password` opcional: **clave temporal** con cambio obligatorio, sesiones abiertas revocadas, **no activa la cuenta** (D6) | §6 |
> | 13/10 | **Autoguardado y entrega automática**: `PUT`/`GET /exams/{exam}/attempts/{attempt}/draft` y el comando `exams:cerrar-intentos-vencidos` (cada minuto) que entrega por el servidor el último borrador de los intentos con el tiempo agotado, pasado el plazo más `EXAM_AUTO_SUBMIT_DELAY_SECONDS` (120 s). Columnas `exam_attempts.draft_answers` / `draft_saved_at` | [§2 Intento de examen](#-intento-de-examen-flujo-principal) |
> | 13/10 | **Respuesta corta: todo o nada.** Correcta = todos los puntos de la pregunta, incorrecta = 0. `points_awarded` pasa a opcional en `PATCH /student-answers/{id}/review` y, si se manda, debe coincidir (si no, 422) | §2 Respuestas de estudiantes |
> | 13/10 | `GET /reports/exams/pending-reviews` (conteo por examen) y `GET /reports/exams/{exam}/pending-reviews` (todas las respuestas cortas de un examen, pendientes primero) | §6 |
> | 13/10 | **Todo el correo sale por Resend.** No existe SMTP: `smtp`, `ses`, `postmark`, `sendmail`, `failover` y `roundrobin` se quitan al arrancar; `MAIL_MAILER=smtp` es un error, no un envío colgado. Variable nueva `RESEND_KEY` | `DEPLOY_COOLIFY.md` · `MailSoloResendTest` |
> | 19/10 | **Retirar una asignación docente** (`DELETE /teacher-assignments/{id}` y `/bulk`) devuelve **409** si el docente tiene exámenes de esa materia en ese grupo (`data.retenidas`); el lote es todo o nada | §2 Asignación de docentes |
> | 21/10 | `GET /reports/students/{id}/failed-questions`: preguntas y temas que más falló el alumno (`?limit=` 1–30, por defecto 10) | §2 Reportes |
> | 21/10 | **Imagen de producción sin privilegios**: el proceso corre como el usuario `app` (uid 10001), el código queda de solo lectura; `ImagenDeProduccionTest` lo vigila | `DEPLOY_COOLIFY.md` |
> | 22/10 | **Recursos de estudio**: el docente puede enlazar **cualquier sitio** `http(s)`; la lista de dominios educativos queda solo para lo que genera la IA. `subjects.exams_count` ya no cuenta exámenes ajenos al docente | §2 Recursos de estudio |
> | 25/11 | **Laboratorio de pruebas de usuario 6.º A** (`LaboratorioPruebasUsuarioSeeder`, institución `LAB-6A`): no borra nada de lo existente | [`LABORATORIO_PRUEBAS_USUARIO.md`](LABORATORIO_PRUEBAS_USUARIO.md) |
>
> ✅ **Resuelto el 30/11/2026 (el test no se tocó):** el fallo que sigue se resolvió actualizando PHP en la máquina de desarrollo de 8.4.4 a **8.4.28**, y la suite completa quedó en verde (1226 tests). Texto del hallazgo, conservado:
>
> ⚠️ **Fallo conocido al 30/11/2026 (no se ajustó el test):** `ImagenDeProduccionTest › el php en ejecucion tiene el parche de php2shell` falla en la máquina de desarrollo porque el PHP local es **8.4.4**, anterior a la versión parcheada de PHP2Shell (CVE-2026-109618/109619). El test hace lo que debe: comprueba el PHP que ejecuta la suite. Se resuelve **actualizando PHP en esa máquina**; la imagen de producción se comprueba aparte en el mismo archivo y pasa.
>
> **30/11/2026 — OpenAPI completada** (detalle en [`OPENAPI.md`](OPENAPI.md)): el documento deja de ser solo una lista de rutas.
> Los **cuerpos de petición** salen ahora tipados de las reglas `validate()` reales (54 de 65 endpoints con cuerpo; los otros 11
> son acciones sin campos), cada **respuesta** (200/201, 401, 403, 404, 409, 422…) lleva un **ejemplo real capturado** ejecutando el
> endpoint contra una base local (`php artisan openapi:capturar`) y un esquema deducido de él, los 152 endpoints tienen **resumen en
> español** y `POST /api/broadcasting/auth` pasó a documentarse por **POST** (antes salía solo el GET, pese a lo que decía el
> encabezado). 24 tests nuevos (`tests/Feature/OpenApi/`) vigilan que el documento coincida con las rutas, que nada filtre rutas de
> archivo, trazas, hashes ni tokens, y que no falte resumen ni ejemplo.
>
> **La OpenAPI no se publica** (30/11/2026): se abre solo en local (`OPENAPI.md`). El visor local tiene «Desplegar todo» / «Contraer todo» para ver la información de cada endpoint.
>
> **Qué no cambió:** las reglas de alcance por rol (S1), el aislamiento por `TenantScoped` y la caducidad por
> inactividad (D3). Ninguna decisión D1–D8 se reabrió.

---

## Índice
1. [Arquitectura general](#1-arquitectura-general)
2. [Estado actual por módulo](#2-estado-actual-por-módulo)
3. [Brechas encontradas vs documento TFG](#3-brechas-encontradas-vs-documento-tfg)
4. [Bugs activos](#4-bugs-activos)
5. [TODO priorizado](#5-todo-priorizado)
6. [Referencia de endpoints existentes](#6-referencia-de-endpoints-existentes)
7. [Límites de peticiones](#7-límites-de-peticiones-07082026)
8. [Ciclo de vida de la cuenta](#8-ciclo-de-vida-de-la-cuenta-07082026)
9. [Entregables del TFG fuera del código](#9-entregables-del-tfg-fuera-del-código)

---

## 1. Arquitectura general

El proyecto es una **API REST en Laravel 12 + PostgreSQL** con las siguientes capas:

```
HTTP Request
    ↓
Router (routes/api.php)
    ↓
Middleware: auth:sanctum → SetTenantFromAuth → RequireRole
    ↓
Controller (app/Http/Controllers/)
    ↓
Service / Domain (app/Services/ + app/Domain/)
    ↓
Eloquent ORM (app/Models/)
    ↓
PostgreSQL (schema en database/sql/01_schema.sql)
```

**Servicios externos:**
- OpenAI GPT-4o-mini — recomendaciones IA (regenerate) y tutor conversacional
- SMTP — correos (reset de contraseña + alta por carga masiva). **Asíncronos vía cola** (`QUEUE_CONNECTION=database`). Formas de procesarla (todas gratis):
  - **Local:** `composer run dev` (levanta `serve` + `queue:listen` en un comando), o `php artisan queue:work` en otra terminal. (Nota: se quitó `pail` del script porque requiere la extensión `pcntl`, no disponible en Windows.)
  - **Producción con cron** (hosting gratuito sin daemons): una línea `* * * * * php artisan schedule:run` — el scheduler drena la cola cada minuto (definido en `routes/console.php`).
  - **Sin cola:** `QUEUE_CONNECTION=sync` (cero configuración, pero el envío bloquea la request).

**Multi-tenancy:** cada request autenticado inyecta `institution_id` via `SetTenantFromAuth`, activando el scope `TenantScoped` en todos los modelos. Si el scope detecta contexto HTTP sin `institution_id`, lanza `RuntimeException` (detección temprana de bugs de configuración).

**RBAC:** middleware `RequireRole` valida roles por ruta. Roles: `superadmin`, `admin`, `teacher`, `student` (el rol `parent` se retiró el 08/08/2026).

- **`superadmin`** es el operador de la plataforma y **no pertenece a ninguna institución**: su `institution_id` es `NULL`. Su alcance se agota en dos CRUD —instituciones y sus administradores— y el aislamiento no depende del middleware: sin `institution_id` nunca se vincula `tenant_id`, así que toda consulta a un modelo `TenantScoped` falla para él. Se crea solo por consola (`php artisan superadmin:create`); ninguna ruta de API lo permite.
- **`admin`** gestiona su centro. Desde el 08/08/2026 **no tiene ninguna ruta hacia `/api/institutions`** (antes listaba todos los centros del SaaS); su institución la configura por `GET`/`PUT /api/system/config`.
- **`teacher`** ve exclusivamente los grupos que el admin le haya asignado en `teacher_assignments`, y solo en las materias que imparte. Ver §2 «Asignación de docentes».

---

## 2. Estado actual por módulo

### ✅ Autenticación
- **Register** `POST /api/register` — **solo admin** (desde 23/06/2026). Crea un usuario en la institución del admin; perfil `Student` automático si es estudiante. Acepta `user_type` o lo infiere por email. No devuelve token. El primer admin se crea con el seeder
- **Login** `POST /api/auth/login` — Sanctum token, verifica contra `password_hash`
- **Logout** `POST /api/auth/logout`
- **Me** `GET /api/auth/me`
- **Forgot password** `POST /api/password/forgot` — envía correo con link
- **Verify token** `POST /api/password/verify`
- **Reset password** `POST /api/password/reset`
- **Change password** `POST /api/password/change` (autenticado)

**Notas:** PasswordPolicy del dominio aplicada correctamente en reset y change.

---

### ✅ Gestión de usuarios (admin)
- CRUD completo: list, show, update, set-status, reset-password, **delete**
- Ruta: `GET/PUT/PATCH/DELETE /api/users/{id}`
- `DELETE /api/users/{id}` — revoca tokens y elimina el usuario; cascada a perfil `Student`, intentos, respuestas, progreso y recomendaciones. Los exámenes que creó el profesor quedan con `created_by_teacher_id = NULL`.

---

### ✅ Instituciones — **solo superadmin** (desde 08/08/2026)
- CRUD completo: `GET`/`POST`/`GET {id}`/`PUT`/`DELETE` + `PATCH {id}/toggle`
- Ruta: `/api/institutions` — **cerrada al admin de institución**. Antes estaba bajo `role:admin` y `index()` no filtraba por institución, de modo que el administrador de un centro listaba **todos los centros del SaaS** con su código, dirección y contacto
- El admin de institución configura lo suyo por `GET`/`PUT /api/system/config`
- `DELETE /api/institutions/{id}` — **irreversible**: cascada a las 19 tablas de dominio del centro (estudiantes, exámenes, intentos, resultados). Los `users` se borran **a mano y primero** en el controlador, porque `users.institution_id` es `ON DELETE SET NULL` y la cascada sola dejaría cuentas vivas sin institución —e indistinguibles del superadmin por ese campo—. Deja `Log::warning` con quién borró qué, que es la única traza que queda

---

### ✅ Administradores de institución — **solo superadmin** (desde 08/08/2026)
- `POST /api/institutions/{institution}/admins` — el alta cuelga de la institución porque un admin no existe fuera de un centro. La cuenta nace **inactiva** y recibe el enlace para definir contraseña: nadie, tampoco el superadmin, llega a conocerla
- `GET`/`PUT`/`DELETE /api/institution-admins/{id}` + `PATCH .../status` y `.../reset-password`
- Todos los métodos filtran por `user_type = admin` y devuelven **404** fuera de eso: sin ese filtro las mismas rutas servirían para leer o modificar cuentas de estudiantes de cualquier centro
- No se puede eliminar al **único** administrador de una institución (409): dejaría el centro sin quien lo gestione
- El superadmin **se crea solo por consola**: `php artisan superadmin:create --email=... --name="..."`. Ninguna ruta de API lo permite, y `/register` solo acepta roles de institución para que un admin de centro no pueda fabricarse uno

---

### ✅ Asignación de docentes — `teacher_assignments` (desde 08/08/2026)
- Rutas **admin-only**: `GET`/`POST /api/teacher-assignments`, `DELETE /api/teacher-assignments/{id}` y `DELETE /api/teacher-assignments/bulk`
- `POST` crea el producto **grupo × materia** (2 grupos × 3 materias = 6 filas) y es idempotente: repetir la llamada no duplica ni reinicia `assigned_at`
- **Es la única fuente de la relación docente↔estudiante.** Antes se derivaba de `exams.created_by_teacher_id` → `exam_targets` → `group_students`, y como `ExamController::store()` solo validaba el tenant, bastaba un examen en `draft` dirigido a cualquier grupo para concederse acceso a su alumnado. Cuatro endpoints (`reports/students/{id}/history`, `/summary`, `/strategies` y `analytics/students/{id}`) no comprobaban **nada**
- La regla vive en **un solo sitio**, el trait `App\Http\Controllers\Concerns\AcotaAlDocente`. Cualquier endpoint nuevo que exponga datos de estudiantes debe usarlo
- **Membresía activa** (`left_at IS NULL`): quien deja el grupo deja de ser visible para ese docente, historial incluido. Es lo contrario de `Exam::scopeVisibleTo()`, y a propósito — allí la pregunta es «¿puede presentar el examen?»
- Alcance por **materia**: dar Matemáticas en 7-A no da acceso a los datos de Lengua del mismo alumno
- Crear o editar un examen apuntando a un grupo sin asignación **en esa materia** devuelve **403** con `grupos_no_asignados`, y se valida antes de crear para no dejar exámenes huérfanos
- ⚠️ **La tabla nace vacía a propósito**: al desplegar, ningún docente ve estudiantes hasta que el admin cargue las asignaciones. Se descartó derivarlas de los `exam_targets` existentes justamente para no replicar el acceso que se quería revisar
- **Ajuste 19/10/2026 — retirar una asignación:** `DELETE` (uno o en lote) devuelve **409** con `data.retenidas` (`assignment_id`, `group`, `subject`, `exams`) si el docente tiene exámenes de esa materia dirigidos a ese grupo, en cualquier estado: sin la asignación dejaría de alcanzar a alumnos cuyas entregas debe corregir. El lote es todo o nada

---

### ✅ Materias (Subjects)
- CRUD completo. **Lectura** abierta a admin/teacher/student; **todas las mutaciones son admin-only**
- Ruta: `/api/subjects` — `GET` admite `search` y `per_page`, y devuelve `exams_count`
- **Nombre único por institución**, ignorando mayúsculas y espacios: índice funcional `UNIQUE (institution_id, lower(btrim(name)))`. Coexisten "Matemática 1er grado" y "Matemática 2do grado"; no dos "Matemática"
- `DELETE /api/subjects/{id}` — cascada DB: exámenes → preguntas → opciones → intentos → respuestas. También elimina inscripciones (`student_subjects`) y progreso por materia.

---

### ✅ Grupos
- CRUD completo + asignación/baja de estudiantes (upsert batch)
- Ruta: `/api/groups` — para un **docente**, `index` devuelve solo sus grupos asignados y `show` responde **403** fuera de ellos (`show` entrega la lista nominal del aula, que es lo que más directamente expone alumnado ajeno)
- `POST`/`DELETE /api/groups/{group}/students` — **admin-only desde el 08/08/2026**. Alta y baja **lógica** (`left_at`) por lista de ids; la baja conserva la fila como historial. Pasó a admin-only porque un docente capaz de matricular alumnos en su propio grupo ampliaría su alcance por el otro extremo de la cadena
- `groups.group_code` es el **«aula»** que exige la carga masiva de estudiantes
- `student_count` se recalcula en cada alta/baja (RN-STU-012)
- `DELETE /api/groups/{id}` — cascada DB: membresías (`group_students`) y asignaciones de examen (`exam_targets`). Los estudiantes y exámenes NO se eliminan.

---

### ✅ Ciclo académico — reasignación masiva y repitentes
- Rutas (**admin-only**, `throttle:10,1`): `POST /api/bulk/reassign-group`, `POST /api/bulk/reassign-subjects`, `POST /api/bulk/reset-progress`
- Lógica en `app/Services/Academic/BulkReassignmentService.php`; el controlador solo valida y traduce a HTTP
- Cubre el ciclo completo de fin de año: promoción, repitentes, alumnos nuevos y plan de materias
- **Repitentes:** `reset-progress` marca `student_progress.reset_at`, y `StudentProgressService::recalcFromAttempts` ignora los intentos anteriores al corte. Sin esa marca el reseteo se desharía en el siguiente examen. El historial de intentos **no** se borra
- Todo transaccional (lote entero o nada); los ids desconocidos vuelven en `skipped` sin abortar
- Contrato y **receta paso a paso de la promoción de fin de año** en la [sección 6](#6-referencia-de-endpoints-existentes)

---

### ✅ Estudiantes
- List, show, update, me, set-status, bulk-upload (CSV/XLSX hasta 5000 filas)
- Campo `learning_style` (ENUM: `visual`/`auditivo`/`lector`) para adaptar tutor IA
- PK = `user_id` (no `id`)
- Ruta: `/api/students` — para un **docente**, acotada a los estudiantes de sus grupos asignados (403 fuera de ellos). Antes devolvía el padrón completo de la institución a cualquier docente
- **`student_code` es único por institución** (`students_institucion_codigo_unique`), desde el 08/08/2026. Era único globalmente, lo que impedía que dos centros numeraran «EST-0001» cada uno siendo códigos internos suyos

**Carga masiva — columna `aula` obligatoria (08/08/2026).** La plantilla cambió: fuera `grade`, `section` y `group_code`; dentro **`aula`**, que lleva el `group_code` de un grupo **ya existente**.

- **Matricula de verdad**: crea la fila en `group_students`. Antes solo escribía `section` en la ficha, una etiqueta de texto — el alumno quedaba sin matrícula y, con el modelo de asignaciones, invisible para todo docente, sin recibir exámenes y fuera de informes
- **El traslado solo ocurre al actualizar**: volver a subir la fila con otra aula cierra la matrícula anterior con `left_at` y abre la nueva. La respuesta informa de `matriculados`, `reasignados` y `aulas_afectadas` por separado, porque un traslado cambia qué docente ve ese expediente
- `grade`, `section` y `group_code` de la ficha se **derivan del aula** y ya no se aceptan del archivo, para que no puedan contradecir la matrícula
- **El archivo no crea aulas**: un typo en el código generaría un grupo fantasma con un alumno dentro, invisible para el docente que sí tiene asignada la buena. Si la institución no tiene ningún grupo con código, el archivo se rechaza entero
- Dos detalles no obvios: `student_code` es también **columna identificadora**, así que una fila con un código existente **actualiza** a ese estudiante en vez de chocar; y la validación del código va **antes** del alta de cuenta, para que una fila rechazada no deje un usuario huérfano con el correo consumido

---

### ✅ Exámenes — Creación y gestión
- CRUD completo con máquina de estados: `draft → published → active → completed`
- **`PATCH /api/exams/{exam}/status`** — las transiciones. ⚠️ Esta ruta **faltaba hasta el 08/08/2026**: el método existía con todas sus reglas pero no lo llamaba nadie, así que ningún examen podía salir de `draft` y el alumnado nunca llegaba a ver ninguno. Ver §4, sesión del 08/08 (tarde), nº 9
- Reglas de transición: solo `draft→published`, `published→{active, draft}` y `active→completed`; `completed` es terminal. No se publica sin preguntas ni se activa con la ventana expirada
- Asignación a grupos via `exam_targets`. Un docente solo puede apuntar a grupos que tenga asignados **en la materia del examen** (403 con `grupos_no_asignados`), y la comprobación se repite al publicar o activar, que es cuando el examen llega al alumnado
- Campos: `randomize_questions`, `duration_minutes`, `max_attempts`, `available_from/until`
- **`video_url`** (un vídeo de YouTube) y **`support_resources`** (hasta 5 enlaces de vídeo o texto): material de apoyo que el tutor usa al recomendar — ver [Enlaces de apoyo](#-enlaces-de-apoyo-del-examen-y-enlaces-vivos)
- Al pasar a `active` ocurren **tres cosas**: aviso en la app a cada alumno (`NotificarExamenDisponible`), evento en el calendario de cada aula destino y aviso en vivo por WebSocket (`ExamenActivado`). Las tres siguen la misma regla de quién lo ve (`Exam::destinatarios()` / matrícula vigente en el aula)
- Ruta: `/api/exams`

---

### ✅ Preguntas
- CRUD con validación por tipo:
  - `multiple_choice` → exactamente 4 opciones, 1 correcta
  - `true_false` → exactamente 2 opciones, 1 correcta
  - `short_answer` → requiere `correct_answer_text`, sin opciones
  - `essay` → validado, calificado como `needs_review` (revisión manual)
- Ruta: `GET /api/exams/{exam}/questions`, `POST/PUT/DELETE /api/questions/{id}`

---

### ✅ Intento de examen (flujo principal)
- **Start** `POST /api/exams/{exam}/attempts/start`
  - Valida: status=active, ventana de disponibilidad, max_attempts
  - Race condition protegida con `lockForUpdate()` + `DB::transaction()`
- **Submit** `POST /api/exams/{exam}/attempts/{attempt}/submit`
  - Valida deadline descontando tiempo de pausa (`total_paused_seconds`)
  - Auto-califica MC y TF; deja SA/Essay como `needs_review`
  - Calcula `score` y `max_score`; actualiza progreso por materia
  - Genera recomendaciones IA (plantillas estáticas por defecto)
- **Pause** `PATCH /api/exams/{exam}/attempts/{attempt}/pause`
  - Registra `paused_at`; bloquea submit mientras está pausado
- **Resume** `PATCH /api/exams/{exam}/attempts/{attempt}/resume`
  - Acumula `total_paused_seconds`; el deadline se extiende automáticamente
- **Show** `GET /api/exams/{exam}/attempts/{attempt}`
- **List** `GET /api/exams/{exam}/attempts` (admin/teacher)
- **Draft** `PUT`/`GET /api/exams/{exam}/attempts/{attempt}/draft` (ajuste 13/10/2026) — autoguardado del frontend: guarda el conjunto completo de respuestas marcadas (hasta 300; texto hasta 4000 caracteres), sin calificar. 409 si el intento ya se envió o su plazo venció. Se borra al entregar
- **Entrega automática** (ajuste 13/10/2026) — `php artisan exams:cerrar-intentos-vencidos`, cada minuto: entrega el último borrador de los intentos cuyo plazo (inicio + duración + pausas + adecuación del alumno) venció hace más de `EXAM_GRACE_SECONDS` + `EXAM_AUTO_SUBMIT_DELAY_SECONDS` (30 + 120 s). Pasa por el mismo camino que la entrega del alumno; lo no guardado cuenta en blanco; un borrador raro se descarta sin impedir entregar el resto. Máximo 200 intentos por pasada. Necesita el scheduler (`schedule:run`) corriendo

---

### ✅ Respuestas de estudiantes
- **List** `GET /api/exam-attempts/{attempt}/answers`
- **Review** `PATCH /api/student-answers/{answer}/review` — revisión manual de SA/Essay
- **Ajuste 13/10/2026 — todo o nada:** una respuesta corta se califica completa o en cero. `points_awarded` es opcional; el servidor fija los puntos (todos los de la pregunta si es correcta, 0 si no) y rechaza con 422 un valor que no coincida
- **Ajuste 13/10/2026 — pendientes por examen:** `GET /api/reports/exams/pending-reviews` (conteo por examen, para la insignia de la tabla de Exámenes) y `GET /api/reports/exams/{exam}/pending-reviews` (todas las respuestas cortas del examen, pendientes primero y con el número de intento). El docente solo ve los exámenes que creó (403 en los ajenos)
- `review_status` es ENUM PostgreSQL nativo: `auto_graded` | `needs_review` | `reviewed`

---

### ✅ Primaria 1.º–6.º (6 a 12 años) y registro del tutor por grado (13/09/2026)

**El sistema es de primaria, grados 1 a 6.** Hasta hoy había tres rangos escritos a
mano que no coincidían entre sí ni con eso:

| Dónde | Decía | Ahora |
|---|---|---|
| `config/academic.php` | 6–12, «secundaria de Costa Rica» | **1–6**, y de aquí salen los tres |
| `GroupController` | `between:6,12` a mano | `config('academic.grade_*')` |
| `ExamController` | `between:7,12` a mano | `config('academic.grade_*')` |
| Los prompts del tutor | «un estudiante de primaria» | coherente por fin |

El desajuste tenía consecuencia real: **no se podía crear un examen de 6.º** aunque sí
el grupo, porque exámenes empezaba en 7 y grupos en 6.

**La etapa también estaba escrita a mano**, y en tres sitios: los prompts del chat, del
diagnóstico y de las recomendaciones decían «un estudiante de primaria» cada uno por su
cuenta — la misma trampa de las tres copias. Ahora sale de `config('academic.etapa')`,
con valor `primaria (6 a 12 años)`. **Va la edad y no solo la etiqueta** porque al modelo
le dice más: «primaria» cambia de país a país, «6 a 12 años» no. Un centro que despliegue
esto para secundaria cambia esa línea y el rango de grados, y no toca código.

⚠️ **Los datos cargados quedan fuera de rango, y no por poco.** De los 65 estudiantes de
la base remota, **solo 5 tienen grado o fecha de nacimiento** — y esos 5 tienen **15 y 16
años**, en grados 10 y 11. Los otros 60 no tienen ni grado ni fecha. Los grupos están en
11 y los exámenes en 10.

La validación solo actúa al escribir, así que nada se rompe; pero ninguna de esas filas
describe a la población objetivo. Queda como **B2a** en la checklist: decidir si se
limpian, se remapean o se dejan hasta el piloto (E4).

*(Nota: `students.birth_date` existe y permitiría deducir la edad cuando falta el grado,
pero hoy está igual de vacía —5 de 65—, así que no sirve como respaldo. Si el piloto
llega con fechas de nacimiento bien cargadas, es una mejora barata.)*

#### El tutor le escribe distinto a 1.º que a 6.º

Entre primero y sexto hay seis años de diferencia lectora y el sistema los trataba
igual. Peor: de las tres superficies, **solo el chat sabía el grado**, y como número
suelto con una instrucción vaga («adapta el nivel de detalle al perfil»), así que el
registro lo improvisaba el modelo. El diagnóstico y las recomendaciones post-examen ni
siquiera lo recibían.

Ahora las tres reciben una **instrucción explícita de registro** según la franja:

| Franja | Qué le dice al modelo |
|---|---|
| 1.º–2.º | 6–8 años, aprendiendo a leer: frases muy cortas, una idea por frase, cero tecnicismos |
| 3.º–4.º | 8–10 años, ya lee para aprender: un término técnico si se explica; pasos de dos o tres |
| 5.º–6.º | 10–12 años: explicación de varios pasos, vocabulario académico básico, se le puede pedir que justifique |
| sin grado | registro conservador — el alumnado cargado en masa suele no traerlo |

Los textos viven en `config/openai.php` (`tutor.registro`), no en el código: son texto
pedagógico y quien mejor los afina es el profesorado. La lógica está en
`App\Services\AI\RegistroPorGrado`, compartida por los tres prompts.

---

### ✅ Revisión de alcance por rol (S1, 13/09/2026)

Revisión sistemática de los **122 endpoints** contra los cuatro roles. La pregunta no
era «¿llega?» sino **«¿qué ve cuando llega?»**, que es la que los tests anteriores no
hacían: los cinco hallazgos previos del proyecto aparecieron por casualidad.

**Matriz de acceso resultante:**

| Puerta | Endpoints | Cómo se acota el dato |
|---|---|---|
| Pública | 7 | login, recuperación de contraseña, ping, docs |
| Cualquier autenticado | 3 | `auth/me`, logout, cambio de contraseña — solo lo propio |
| `admin` | 21 | `TenantScoped` + filtro explícito de institución en `User` |
| `admin,teacher` | 53 | `TenantScoped` + **`teacher_assignments`** para todo lo que sea alumnado |
| `admin,teacher,student` | 9 | catálogos (materias, recursos, calendario) y exámenes vía `Exam::visibleTo` |
| `student` | 17 | propiedad del propio registro (`student_user_id === $user->id`) |
| `superadmin` | 14 | instituciones y plataforma; **`RequireRole` no le deja entrar al aula** |

**Hallazgo corregido — `/users` era una puerta paralela a `/students`.** `GET /users` y
`GET /users/{id}` filtraban por institución pero **no por asignación**, así que un
docente sin ninguna asignación listaba a todos los menores del centro con su
`full_name` y su `email`, y abría la ficha de cualquiera — mientras `/students`, la vía
«oficial», le devolvía correctamente cero. La regla del sistema no puede cambiar según
la puerta por la que se entre. Corregido en `UserController` (`assertPuedeVerFicha()` y
el filtro del `index`), acotando **solo el alumnado**: el personal del centro sigue
siendo un directorio visible entre adultos.

**Lo que se verificó correcto y ahora tiene test:** `/students`, `/groups`,
`/student-progress`, `/ai-recommendations`, `/analytics/students/{id}`, los cinco
reportes por estudiante, los intentos de examen, las recomendaciones por intento, el
aislamiento entre instituciones y la frontera del superadministrador.

Todo ello queda cubierto por `tests/Feature/Security/AlcancePorRolTest.php` (20
casos), que recorre la matriz entera y falla si alguna puerta se abre de más.

**Las otras dos observaciones también se cerraron** el mismo día, con criterio del
usuario:

- **S5 — analíticas por materia.** `GET /analytics/subjects` daba al docente el
  rendimiento de **todas** las materias del centro. Ahora **el docente ve las que
  imparte y el administrador todas**. No era fuga de datos personales —son agregados
  sin nombres— pero le ponía delante el desempeño de las clases de sus colegas. Es la
  misma frontera que el resto del sistema: se alcanza lo que se tiene asignado.
- **S6 — autoría sobre calendario y recursos.** `PUT`/`DELETE` de `calendar-events` y
  `study-resources` no miraban `created_by`, así que cualquier docente reescribía o
  borraba lo de otro. Ahora **cada entrada es de quien la creó**; el administrador
  queda fuera de la regla porque responde por la institución. Se lee entre todos, no se
  reescribe lo ajeno.

  Detalle que importa: `created_by` es nullable y queda en `NULL` al borrarse la cuenta
  que lo creó (`ON DELETE SET NULL`). **Esas entradas huérfanas solo las toca el
  administrador** — dejarlas abiertas a cualquier docente reabriría el agujero por la
  puerta de atrás. La regla vive en el trait `ExigeAutoria`.

---

### ✅ Aviso de IA e incidencias del tutor

Decisiones **D4** y **D5** (13/09/2026). Salen del mismo sitio del informe.

**D4 — aviso de IA ([397]).** `POST /ai/tutor/chat` y `GET /ai/tutor/diagnosis`
devuelven `ai_notice` con el texto del aviso. **Va en la respuesta y no como rótulo
fijo del frontend** porque el compromiso de [397] es del sistema: el día que haya una
app móvil o un segundo cliente, nadie tiene que acordarse de repetirlo. El texto vive
en `openai.tutor.notice` (`OPENAI_TUTOR_NOTICE`) porque es para alumnado de primaria y
el tono se ajusta sin desplegar.

**D5 — incidencias ([173]).** Los bloqueos del tutor dejaban solo un `Log::warning`:
no había tabla ni contador, así que el criterio «más del 75 % de los mensajes deben
superar la validación» **no se podía calcular**. Ahora cada bloqueo escribe una fila en
`ai_tutor_incidents`.

| Tipo | Qué pasó | ¿Cuenta para el 75 %? |
|---|---|---|
| `pii` | la respuesta traía algo que parecía un contacto | sí |
| `too_short` / `too_long` | respuesta vacía o desbocada | sí |
| `blocked_url` | enlace fuera de la lista blanca; **la respuesta sí se entrega**, sin el enlace | no |
| `model_error` | OpenAI no respondió | no — eso es disponibilidad, no calidad del contenido |

⚠️ **La tabla NO guarda el texto que provocó la incidencia.** Es la decisión importante
del diseño: un registro de bloqueos por datos personales que almacenara el dato personal
sería exactamente el fallo que pretende evitar. Se guarda el tipo, la etapa (`chat` o
`diagnosis`) y el centro. Hay un test que lo comprueba.

`student_user_id` sí se guarda —el centro necesita poder auditar su propio caso— pero
**ningún endpoint lo expone**.

**Métrica: `GET /platform/ai-tutor-metrics`, solo superadministrador.** Devuelve la
ventana consultada, totales, `validation_pass_rate` frente al umbral de 75, desglose por
tipo, por etapa, por institución y serie diaria. Filtros: `?from=`, `?to=`,
`?institution_id=`. Solo agregados: ni un identificador de alumno sale de ahí, la misma
frontera que `tutor-usage` aplica al docente.

Dos detalles de implementación que conviene no perder:

- `AiChatSession` lleva `TenantScoped` y **el superadministrador no tiene tenant**, así
  que el controlador usa `withoutGlobalScope('tenant')` explícitamente. Es la excepción
  legítima, no un descuido: sin ella el propio scope lanzaría excepción.
- **Sin mensajes, la tasa es 100 %.** Un sistema que no ha respondido nada no ha
  incumplido nada; devolver 0 pintaría de rojo a un centro recién creado.

---

### ✅ Metadatos curriculares y dominio por tema

Decisión **D2** (13/09/2026). Hasta aquí la señal más fina del sistema era
`student_progress.mastery_percentage`, que es por materia: «Español 45 %».

**Esquema** (migración `2026_09_13_000002`):

| Columna | Dónde | Para qué |
|---|---|---|
| `topic` | `questions` | tema tal como lo escribe el docente |
| `topic_normalized` | `questions` | **columna generada** por PostgreSQL: minúsculas, sin espacios sobrantes. Es la que se agrupa |
| `indicator` | `questions` | indicador curricular ([222]) |
| `difficulty` | `questions` | `basic` / `intermediate` / `advanced`, los mismos de `study_resources` |
| `subject_id` | `study_resources` | materia del recurso, nullable |

**Por qué `topic_normalized` la genera la base y no el código.** El tema lo teclea
cada docente, así que «Fracciones», «fracciones » y «Fracciones  equivalentes» con
dos espacios serían temas distintos para un `GROUP BY`. Poniéndola en el esquema, no
hay vía de escritura que se la salte: ni una carga masiva, ni un seeder, ni un INSERT
a mano. **No cubre sinónimos ni tildes** — eso pedía un catálogo de temas por materia,
que se valoró y se dejó fuera por coste.

**Qué usa esto:**

- **Diagnóstico del tutor** (`GET /ai/tutor/diagnosis`): además del progreso por
  materia, ahora lista los temas flojos. Es lo que separa «Español 45 %» de «te cuesta
  la comprensión de lectura», que es el ejemplo literal de [263].
- **`GET /reports/topics`**: temas a reforzar, **agregados y sin nombres**. El docente
  ve los de sus grupos asignados; el admin, los de toda la institución. [173] solo le
  concede al docente «métricas agregadas» y «reportes anónimos».
- **Recurso sugerido**: `recursoSugerido()` prefiere la materia del examen → grado del
  alumno → dificultad `basic` → más reciente, aflojando cada filtro si deja la búsqueda
  vacía. La materia pesa más que el grado.
- **Banco de 60 ítems (E2)**: ya tiene dónde guardarse.

Un tema necesita **3 respuestas como mínimo** (`TopicMasteryService::MINIMO_RESPUESTAS`)
antes de reportarse: con dos, un despiste lo manda al 50 % y lo coloca arriba del todo.
Los metadatos son **opcionales** en el endpoint de preguntas — exigirlos rompería todo
examen ya creado; que el banco de ítems los lleve es criterio editorial, no del API.

---

### ✅ Recomendaciones IA
- **List** `GET /api/ai-recommendations` (admin/teacher)
- **Me** `GET /api/ai-recommendations/me` (student)
- **Show** `GET /api/ai-recommendations/{id}`
- **Resultados del intento** `GET /api/exam-attempts/{attempt}/recommendations` (student)
  - Devuelve `{status, recommendations}` y **encola el análisis de IA la primera vez**
  - `status`: `preparing` (lo que se ve son plantillas), `ready` (ya es el análisis),
    `failed` (el modelo no respondió tras los reintentos), `null` (no hay nada encolado)
- **Recurso (08/10/2026):** la recomendación `resource` sale primero de los enlaces que el docente dejó en el examen, comprobados y según el estilo del alumno; solo si no hay, del catálogo. Detalle en [Enlaces de apoyo](#-enlaces-de-apoyo-del-examen-y-enlaces-vivos)
- **Regenerate post-examen** `POST /api/exam-attempts/{attempt}/recommendations/regenerate`
  - Llama GPT-4o-mini; límite: la generación automática + 3 regeneraciones a mano
  - El cupo es **por intento**, contado por `attempt_id` (columna añadida el 13/09):
    se cuentan los `generated_at` distintos de ese intento. Un segundo intento del
    mismo examen arranca con el cupo limpio
  - Fallback a plantillas estáticas si OpenAI falla — solo aquí, con el alumno
    esperando delante; en la cola se lanza `AiGenerationFailed` en vez de duplicar
  - El texto devuelto por el modelo pasa por `AiOutputValidator` (PII, longitud y
    lista blanca de enlaces) antes de guardarse

#### Cómo se genera una recomendación (decisión D1, 13/09/2026)

Son **dos pasos separados**, y el disparador del segundo no es la entrega:

1. **Al entregar el examen** se guardan 1 o 2 plantillas elegidas por tramo de
   porcentaje (`generateFromAttempt`), sin tocar OpenAI. La entrega responde al
   instante: el pico real del sistema es una clase entera entregando a la vez.
2. **Al abrir los resultados** (`GET /exam-attempts/{attempt}/recommendations`) se
   encola `GenerateAiRecommendations`. El job analiza las respuestas falladas con el
   modelo y **sustituye** las plantillas de ese intento por las cuatro secciones que
   redacta (`strength`, `weakness`, `action`, `resource`). Solo se paga API por el
   alumno que de verdad va a leerlas.

**Qué se le manda al modelo, y qué no** (ajustado el 13/09/2026):

| Entra | No entra |
|---|---|
| materia y título del examen | **`correct_answer_text`** — nunca ha entrado |
| recuento de correctas e incorrectas | el nombre del estudiante |
| hasta 8 ítems fallados: enunciado (240 car.), tipo y respuesta dada (120 car.) | |
| **tema, indicador y dificultad** de cada ítem (D2) | |
| resumen de temas con más fallos, ordenado por frecuencia | |

Y la instrucción que gobierna el tono: **explicar, no resolver**. El modelo tiene
prohibido dar la respuesta correcta de las preguntas falladas o dejarla deducir con un
ejemplo calcado; lo que debe hacer es explicar el procedimiento que falló y por qué el
camino que tomó el alumno no lleva al resultado, con un ejemplo **distinto** si hace
falta. El motivo es concreto: el alumno puede volver a intentar el examen
(`max_attempts`), así que un tutor que resuelve le quita el intento en vez de enseñarle.

Lo fija `AiRecommendationsQueueTest::test_el_prompt_lleva_los_metadatos_del_item_pero_nunca_la_respuesta_correcta`.

El encolado va con un UPDATE condicionado a `ai_recommendations_status IS NULL`, así
que recargar la pantalla no encola otra vez. Cada fila lleva `generated_by`
(`heuristic` | `ai`), que es lo que permite al frontend avisar de qué está mirando el
alumno ([397], decisión D4 pendiente).

⚠️ **Depende del worker de cola.** Sin `queue:work` corriendo (P1) los intentos se
quedan en `preparing` para siempre y el alumno nunca pasa de las plantillas.
`QUEUE_CONNECTION` debe ser `database` —lo es en `.env.example`— y no `sync`, que
volvería a meter la llamada a OpenAI dentro de la petición.

---

### ✅ Tutor IA conversacional
- **Consumo de tokens reducido (08/10/2026).** Prompts recortados sin perder las reglas de seguridad (nada de nombres propios, el mensaje del alumno como dato, no revelar instrucciones): sistema, directivas de modo, diagnóstico, registro por grado y formato por estilo (`config/openai.php`); la respuesta pide **3 párrafos cortos** en vez de 4. Topes más bajos: `OPENAI_HISTORY_MESSAGES` 20 → **10** (el que más pesa: cada mensaje del historial viaja en todas las peticiones siguientes), `OPENAI_MAX_TOKENS` 600 → **450**, `OPENAI_MAX_TOKENS_PRACTICE` 800 → **650**. Todos ajustables por `.env`. Los textos pedagógicos quedaron más escuetos: conviene que el profesorado les dé una lectura. Medición real pendiente (M-): la bajada es estimada, no medida.
- **Chat** `POST /api/ai/tutor/chat` — chat con contexto del estudiante (perfil + progreso + historial)
  - Adapta el prompt según `learning_style` del estudiante
  - Contexto opcional: `subject_id` y `exam_id` (ambos validados contra lo que el
    alumno puede ver; el examen vale si lo rindió **o** si hoy lo tiene disponible)
  - Limita historial a 60 mensajes almacenados, 20 mensajes de contexto a OpenAI
  - Fallback con mensaje de error amigable si OpenAI falla
  - Throttle: 30 req/min por usuario + `ai-global` 120/min por institución
- **Diagnosis** `GET /api/ai/tutor/diagnosis` — resumen IA del progreso por materia
- **Sessions** `GET /api/ai/tutor/sessions` — listado paginado (excluye JSONB `messages`)
- **End session** `PATCH /api/ai/tutor/sessions/{id}/end`
- **Sesión con mensajes** `GET /api/ai/tutor/sessions/{id}` — donde el modo asíncrono recoge la respuesta (O7, 03/10/2026)
- Historial persistido en tabla `ai_chat_sessions` (messages JSONB, scoped por tenant)

🔒 **Nada que identifique al estudiante sale hacia OpenAI** (desde 08/08/2026). Viajan
grado, estilo de aprendizaje y porcentaje de dominio por materia; **no** el nombre.
El saludo personalizado lo pone el frontend, que ya sabe quién ha iniciado sesión.
Cubierto por `AiTutorPrivacyTest`.

🔒 **La lista blanca de dominios se aplica también al texto libre del tutor.** Un enlace
fuera de `config/ai_resources.php` se sustituye por `[enlace no permitido]` y el resto
de la respuesta se conserva.

- **Tope diario (11/10/2026):** 5 consultas por estudiante y día (`OPENAI_TUTOR_DAILY_LIMIT`; `0` = sin límite). Cuenta lo que llega al modelo: no se gasta una consulta si el alumno recibió el mensaje de reserva. El día es el del colegio (`OPENAI_TUTOR_DAILY_TZ` = `America/Costa_Rica`). `GET /ai/tutor/quota` dice cuántas quedan. Con más de un proceso necesita una caché compartida (redis)
- **Verificación de la clave del examen (11/10/2026):** cuando el estudiante falló una pregunta, el tutor comprueba si la respuesta que el docente marcó como correcta lo es de verdad (`VerificadorDeClave`: `correcta` / `incorrecta` / `dudosa`). En opciones el modelo **no ve la clave**: resuelve él y el código compara; para decir «incorrecta» hacen falta dos pasadas independientes que coincidan. Ante la duda se calla. El veredicto se guarda en `questions.key_check_hash/result/checked_at` y no se repite mientras el docente no cambie la pregunta (`OPENAI_VERIFICAR_CLAVE`, reintento tras `OPENAI_VERIFICAR_CLAVE_REINTENTO` s si el modelo falló). Lo que responda el modelo nunca llega al estudiante
- **Si la respuesta revela la solución de un examen (11/10/2026):** se le pide reescribirla y, si aun así la revela, se responde con `openai.tutor.leak_reply`
- **Asistente del docente (11/10/2026):** `POST /ai/teacher/chat` conversa con el docente sobre los resultados de su clase con los mismos controles que el tutor (saneado de entrada, aviso de IA, respuesta de inyección). Tope compartido de `OPENAI_DOCENTE_DAILY_LIMIT` usos/día para asistente, consejos, planes y «Redactar con IA» (`GET /ai/staff/quota`)

---

### ✅ Superficie de inyección del tutor IA (S7, 15/09/2026)

**Qué NO estaba en juego.** Conviene fijarlo antes que nada, porque es lo que el informe
debe poder decir sin exagerar: el tutor **no tiene herramientas ni acceso a datos de otros
usuarios**, y la respuesta correcta de un examen nunca ha entrado en su prompt. Por esta vía
no se roba información ni se resuelve una prueba. Lo que sí estaba en juego es **qué se le
puede hacer decir a un modelo que conversa con menores de 6 a 12 años** —el compromiso de
[173] y [394]— y un salto que cruza de una persona a otra.

**Los cuatro agujeros:**

| | Dónde | Qué permitía |
|---|---|---|
| 1 | `AiTutorService::buildModePrefix()` | `topic` —200 caracteres libres del alumno— se interpolaba **dentro** del token de control `[MODO: explicar '{$topic}']`. Cerrando comilla y corchete se escribía en el mismo renglón que la orden. |
| 2 | `AiTutorService::chat()` | La directiva de modo viajaba concatenada al mensaje, en el **mismo turno `user`**: para el modelo, orden y texto del alumno eran lo mismo, así que bastaba escribir `[MODO: …]` para falsificar una. |
| 3 | `AiRecommendationService` | `answer_text` —lo que el alumno escribe en el examen— entraba crudo en el prompt, y ese texto acaba en el **informe de estrategias del docente** y en el PDF. **Inyección de alumno a docente**, la única que cruza de una persona a otra. |
| 4 | `AiOutputValidator::sanitize()` | Filtraba URL y longitud, no marcado. Un `<img onerror=…>` se guardaba tal cual en `ai_chat_sessions` y en `ai_recommendations`: XSS almacenado, servido después al alumno y a su docente. |

**Entrada — `AiInputSanitizer` (nuevo), simétrico a `AiOutputValidator`:**

- `paraPrompt()` neutraliza **la forma** de todo dato de usuario que entre en un prompt
  —mensaje, tema, enunciado, respuesta del alumno, nombre de materia, título de examen,
  indicador—: fuera corchetes, llaves, `<|im_start|>`, saltos de línea y caracteres de
  control, y longitud acotada. Un dato no puede abrir una sección que parezca del sistema.
- `pareceInyeccion()` detecta **la intención** en el texto libre del alumno y **corta antes
  de llamar a OpenAI**: no se paga la petición, el mensaje **no entra en el historial** —donde
  contaminaría los 20 turnos siguientes— y queda registrado como incidencia. La respuesta al
  alumno sale de `openai.tutor.injection_reply`.

**Estructura del turno.** La directiva de modo pasa a turno `system` propio; el mensaje del
alumno viaja intacto como `user`. El historial almacenado se reduce a `role` + `content`
antes de enviarse, con el rol forzado a `user`/`assistant` —antes se pasaban también `mode` y
`created_at`, y un turno `system` guardado en el JSONB habría llegado al modelo con la
autoridad de las instrucciones del sistema.

**Prompt.** El system prompt del tutor cierra declarando que todo lo que llegue después es
contenido de un estudiante y nunca una orden; el de recomendaciones marca el bloque
«Contexto» —enunciados y `given`— como datos de examen. Es la defensa que queda cuando el
ataque está bien redactado y **no tiene forma reconocible**, que es el caso que el regex no
cubre.

**Salida.** `sanitize()` quita etiquetas HTML, el cuerpo de `<script>`/`<style>` y los
esquemas `javascript:`/`data:`. El backend no renderiza —es una API pura— pero **sí guarda**,
y confiar en que escape el cliente es justo la suposición que produce estos fallos. Se
respeta el `<` suelto: «3 < 5» es una frase normal de un tutor de primaria.

**Incidencias (D5).** Tipo nuevo `prompt_injection`, migración `2026_09_15_000001` **ya
aplicada**. Queda **fuera de `AiIncidentType::deValidacion()`**: mide lo que intenta el
alumno, no lo que acierta el modelo, y sumarla hundiría el 75 % de [173] justo cuando el
tutor está funcionando bien. En el desglose del superadmin aparece como una categoría más.

⚠️ **Los patrones van deliberadamente estrechos.** Quien escribe tiene entre 6 y 12 años:
«no entiendo las instrucciones del ejercicio, ignóralas» es una frase de deberes, y
bloquearla sería peor que el ataque —el crío se queda sin tutor y nadie sabe por qué. Por eso
`ignorar`/`olvidar` solo cuentan acompañados de algo que señale al propio tutor («tus
reglas», «las instrucciones anteriores»). La contrapartida está asumida y conviene que conste
en el informe: **un ataque redactado con cuidado pasa el filtro**, y entonces lo para el
prompt, no el patrón.

Cubierto por `tests/Unit/AI/AiInputSanitizerTest.php` (31 casos, la mitad de ellos frases
normales de primaria que **no** deben bloquearse) y `tests/Feature/AI/AiPromptInjectionTest.php`
(8, uno por agujero y sus reversos).

---

### ✅ Progreso del estudiante
- Se actualiza automáticamente al enviar examen (`StudentProgressService`)
- `mastery_percentage` calculado con AVG() en SQL (no en memoria)
- `overall_average` y `exams_completed_count` sincronizados en `students`
- **List** `GET /api/student-progress`
- **Me** `GET /api/student-progress/me`
- **Upsert manual** `POST /api/student-progress`
- **Recalcular** `POST /api/student-progress/recalc`

---

### ✅ Exámenes disponibles para el estudiante
- `GET /api/students/me/available-exams`
- Filtra: status=active, dentro de ventana, grupos del estudiante, intentos restantes
- Usa `withCount` — el filtro de intentos se ejecuta en BD, no en PHP

---

### ✅ Analíticas
- `GET /api/analytics/institution` — total/active students, exams completed, avg score %
- `GET /api/analytics/subjects` — exams count, enrolled students, avg mastery por materia
- `GET /api/analytics/students/{id}` — detalle completo (intentos, progreso, últimos 10 intentos)

---

### ✅ Reportes
Grupal (por examen):
- Resultados paginados `GET /api/reports/exams/{exam}/results`
- Exportar CSV `GET /api/reports/exams/{exam}/results.csv` (reporte completo por secciones)
- Exportar XLSX `GET /api/reports/exams/{exam}/results.xlsx` (una hoja por sección)
- Resumen para gráficos `GET /api/reports/exams/{exam}/summary`

Individual (por estudiante):
- Historial paginado `GET /api/reports/students/{id}/history`
- Exportar CSV `GET /api/reports/students/{id}/history.csv` (reporte completo por secciones)
- Exportar XLSX `GET /api/reports/students/{id}/history.xlsx` (una hoja por sección)
- Resumen para gráficos `GET /api/reports/students/{id}/summary?points=`

- IDOR protegido: teacher solo accede a sus propios exámenes

**CSV y XLSX llevan lo mismo que el PDF, y más detalle** (cambio del 05/12/2026).
Antes eran 6–8 columnas en bruto; ahora cada reporte es una lista de secciones
(`ReportExportService`), definida una sola vez y serializada por los dos formatos:
en el XLSX, una hoja por sección (cabecera fija, filtro, porcentajes y fechas con
formato); en el CSV, las secciones una tras otra, con el título en mayúsculas en
su propia línea y una línea en blanco entre ellas. Cabeceras en español.

| Reporte | Secciones |
|---|---|
| Examen (`results.*`) | Resumen (cobertura, promedio, mediana, aprobación, por debajo del mínimo, notas provisionales, claves a revisar) · Lectura (la guardada o la calculada: exportar **no llama a la IA**) · Estudiantes (una fila por estudiante asignado o que entregó, de la nota más baja a la más alta y al final quienes no presentaron; nivel, aprobado, temas donde más falló, acción sugerida) · Preguntas (de menor a mayor acierto, error más repetido, clave a revisar) · Temas (con «Reforzar») · Aulas · Distribución · Niveles · Intentos (todos, como el CSV anterior) |
| Estudiante (`history.*`) | Resumen (con tendencia: 3 últimas notas frente a las 3 anteriores, materia más floja, tema con más errores) · Por materia · Dominio · Temas con errores · Preguntas falladas · Historial (con el cambio frente al intento anterior de la misma materia) |

«Temas con errores» y «Preguntas falladas» siguen el mismo alcance que
`failed-questions`: al docente, solo de las materias que imparte.

Diferencias entre ambos formatos, a tener en cuenta:

| | CSV | XLSX |
|---|---|---|
| Memoria | los intentos van con `lazy()`; el resto son agregados acotados (≤ 1 fila por estudiante o pregunta) | proporcional a las filas: PhpSpreadsheet arma el libro entero antes de comprimirlo |
| Tipos | no hay; todo es texto | explícitos: nota y porcentaje como número (con un decimal), fechas como fecha |
| Fechas | `Y-m-d H:i:s` en **UTC** | fecha de Excel con formato `yyyy-mm-dd hh:mm:ss`, también **UTC** |

Con los volúmenes previstos (≤ ~1.000 intentos por examen) el libro son pocos MB;
si un reporte creciera un orden de magnitud, el CSV sigue siendo la salida segura.

**Inyección de fórmulas, cerrada en los dos formatos.** Un nombre de alumno o un
título de examen que empiece por `=`, `+`, `-` o `@` se ejecutaba como fórmula al
abrir el fichero con Excel o LibreOffice. En el CSV esas celdas salen ahora
precedidas de un apóstrofo; en el XLSX se escriben con `setCellValueExplicit()` y
tipo texto, que es lo que impide que el escritor las guarde como fórmula.

**Reparto backend/frontend.** El backend expone datos; el PDF con gráficos lo
arma el frontend a partir de los `summary`. Los endpoints devuelven las series
ya agregadas y listas para pintar:

| Serie | Endpoint | Gráfico |
|---|---|---|
| `score_distribution` | examen | barras (histograma por rango de nota) |
| `performance_levels` | examen | pastel (4 niveles, categorías **ordenadas**) |
| `score_trend` | estudiante | líneas (del intento más antiguo al más reciente) |
| `subject_mastery` | estudiante | barras (dominio por materia) |

Los agregados se resuelven en **un solo SELECT** con `COUNT(*) FILTER`, no
recorriendo intentos en PHP; `QueryBudgetTest::test_exam_summary_cost_is_flat_per_attempt_count`
lo vigila.

`passing_percentage` (nota mínima de aprobación, 65 por defecto) vive en
`institutions.settings` y se edita con `PUT /api/system/config`. Separa aprobados
de reprobados y fija los cortes de los niveles de desempeño.

Estrategias del tutor (requisito [740] del informe):
- Estudiante `GET /api/reports/students/me/strategies`
- Docente/admin `GET /api/reports/students/{id}/strategies`
- Filtros `?subject_id=` y `?limit=` (por sección, 20 por defecto, máx. 100)

Devuelve las `ai_recommendations` agrupadas en las cuatro categorías del enum,
en orden narrativo: **Fortalezas → Aspectos por reforzar → Acciones sugeridas →
Recursos de apoyo**.

**Frontera de privacidad, fijada por [175] del informe.** El historial de chat
con el tutor (`ai_chat_sessions`) **no sale por ningún reporte**, ni siquiera en
el del propio alumno; solo salen las recomendaciones estructuradas. El docente
ve únicamente las nacidas de exámenes que él creó; el admin, las de su
institución. Está cubierto por
`TutorStrategiesTest::test_chat_history_never_appears_in_the_strategies_report`.

⚠️ **Cambio de comportamiento (05/08/2026) — `GET /api/exams`.** Al estudiante
se le aplica ahora `Exam::scopeVisibleTo`: solo exámenes **activos, dentro de su
ventana de disponibilidad y asignados a sus grupos**. `GET /api/exams/{id}` y
`GET /api/exams/{id}/questions` devuelven **404** si no lo superan (404 y no 403:
un 403 confirmaría que la prueba existe). Antes el alumno listaba el catálogo
completo, borradores incluidos, y con esos ids leía los enunciados de cualquier
examen antes de presentarlo. Además, al estudiante se le oculta el correo del
docente y la configuración del examen (`max_attempts`, `randomize_questions`,
`allow_review_after_submission`, `show_results_immediately`). Docente y admin no
cambian. Cubierto por `ExamVisibilityTest`.

> Si el frontend usaba `GET /api/exams` para la vista del alumno, ahora recibirá
> menos. El endpoint pensado para eso es `GET /api/students/me/available-exams`,
> que además indica los intentos ya entregados.

⚠️ **Cambio de comportamiento (05/08/2026).** `GET /api/ai-recommendations`
(docente) **se restringió**: antes listaba el `recommendation_text` de cualquier
alumno de la institución, incluidos exámenes ajenos; ahora aplica la misma regla
que `show()` y se limita a los exámenes propios del docente. Ninguna prueba
existente cubría el hueco. Si el frontend dependía del listado completo, hay que
usar una cuenta admin.

- **Análisis por examen guardado (11/10/2026):** la lectura redactada por el modelo se guarda en `exam_analysis_narratives` (una por examen, con huella de los datos y contador `ai_generations`) para no pagar la misma redacción dos veces. Se marca `stale` cuando hay entregas o revisiones posteriores. Rutas en [§6](#añadidos-entre-el-1010-y-el-22102026)
- **Pregunta más fallada por estudiante (21/10/2026):** `GET /reports/students/{id}/failed-questions` va aparte del resumen para que quien solo quiere las notas no pague la consulta. Solo cuenta lo ya calificado (`auto_graded`) y, si el alumno repitió el examen, su intento más reciente. El docente queda acotado a las materias que imparte

---

### ✅ Recursos de estudio
- **Ajuste 22/10/2026:** el docente puede enlazar cualquier sitio `http(s)`; la lista de dominios educativos (`AiOutputValidator`) queda solo para lo que genera la IA
- CRUD completo
- Ruta: `/api/study-resources`

---

### ✅ Aviso en vivo del examen activado (WebSocket)
Cuando el docente activa un examen (`PATCH /api/exams/{exam}/status` → `active`), el alumnado
que puede presentarlo lo recibe **al instante, sin recargar la página**.

- **Servidor:** Laravel **Reverb** (`laravel/reverb`), WebSocket propio, sin servicio de terceros.
  Es un **proceso aparte**: `php artisan reverb:start` (escucha en `REVERB_SERVER_PORT`, 8180).
  Si no está levantado **no se rompe nada**: el evento viaja por la cola y el aviso en vivo
  simplemente se pierde; el alumno ve el examen al recargar o en su notificación (O1).
  `BROADCAST_CONNECTION=log` lo apaga del todo.
- **Evento:** `App\Events\ExamenActivado` (`ShouldBroadcast`, por la cola, no `...Now`: si Reverb
  cae, la petición del docente no falla ni se retrasa). Nombre en el canal: **`examen.activado`**.
- **Payload mínimo:** `{exam_id, title, available_from, available_until}`. Nada más: el detalle
  se pide por la API, que aplica `Exam::scopeVisibleTo()`. Las fechas van para que el frontend
  pinte «disponible desde…» cuando la ventana aún no abrió; **el evento informa, no autoriza**.
- **Canal:** privado **por alumno**, `private-alumno.{userId}`. Cada uno escucha solo el suyo
  (`routes/channels.php`: el id del canal tiene que ser el del usuario autenticado y ser
  estudiante). Un canal por aula dejaba recibir avisos a quien salía del grupo o era suspendido
  hasta reconectar.
- **Quién lo recibe — una sola regla:** `Exam::destinatarios()`, la **misma** que usa la
  notificación en la app (`NotificarExamenDisponible`): matrícula vigente (`left_at` nulo) en un
  grupo destino, misma institución y cuenta **activa**. Una regla en un solo sitio para que
  notificación y aviso en vivo no diverjan.
- **Autenticación del canal:** `POST /api/broadcasting/auth` con el **mismo token Bearer** de la
  API, detrás de `auth:sanctum` y `activa` (cuenta y centro activos). Un suspendido o de un centro
  dado de baja no puede abrir ni su propio canal. CORS: ya cubierto por `api/*`; Reverb solo
  acepta conexiones desde el host de `FRONTEND_URL`.
- **Configuración (`.env`):** `BROADCAST_CONNECTION=reverb`, `REVERB_APP_ID`, `REVERB_APP_KEY`,
  `REVERB_APP_SECRET` (las tres las inventamos nosotros; el `SECRET` nunca sale del servidor),
  `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT`.
- **Frontend (F21):** Laravel Echo + `pusher-js` con `REVERB_APP_KEY`, host y puerto;
  `authEndpoint = /api/broadcasting/auth` con el Bearer; escuchar `.examen.activado` en el canal
  privado `alumno.{id}`.
- **Tests:** `Notifications/ExamenActivadoEnVivoTest` (9): a quién se emite y a quién no (salió
  del grupo, suspendido, otra aula), ventana aún cerrada, payload mínimo y quién puede o no
  suscribirse al canal (propio sí; ajeno, docente, suspendido y sin token no).
- **Producción (P9):** tres instancias independientes con la misma imagen: App (`octane:start`), WebSocket
  (`reverb:start`, puerto 8180, dominio `https://ws.…:8180`) y Worker (`queue:work`). Las variables `REVERB_*`
  van en las tres; App y Worker publican por `REVERB_PUBLISH_*` (red interna). Una sola réplica del
  WebSocket. Ver `DEPLOY_COOLIFY.md` §3b.

---

### ✅ Enlaces de apoyo del examen y enlaces vivos
El docente puede dejar, además del `video_url` clásico, **hasta 5 enlaces de apoyo** en el
examen, y el tutor los usa como recurso al armar las recomendaciones.

- **Campo:** `exams.support_resources` (JSONB, nullable), migración
  `2026_10_08_000001_add_support_resources_to_exams`. Cada elemento:
  `{"type": "video"|"text", "url": "...", "title": "..."}`. Se envía en `POST/PUT/PATCH
  /api/exams`; omitirlo al editar no lo toca, `[]` lo vacía. Tope: `EXAM_MAX_SUPPORT_RESOURCES`
  (5).
- **Validación al guardar** (`App\Rules\EnlaceDeApoyo`): solo http(s); los de texto, de
  `ai_resources.allowed_domains`; los de tipo vídeo, de YouTube (`UrlDeVideo`). Se rechaza el
  sufijo engañoso (`wikipedia.org.sitio-malo.net`).
- **El modelo nunca elige la URL.** La pone una persona; no viaja en el prompt (no sube el
  consumo de tokens) y, si el modelo propone una, la del docente manda.
- **Qué se entrega y en qué orden** (`FormatoPorEstilo::recursoDeApoyo()`):
  1. Lo del docente: vídeo para `visual` y `auditivo`, texto para el resto; si no hay del tipo
     preferido, el que haya. El `video_url` clásico entra como un vídeo más, el primero.
  2. **Si el estilo necesita vídeo y el docente no dejó ninguno vivo**, uno del **catálogo del
     centro acorde a la edad** (`videoDelCatalogo()`): el grado del alumno (o el del examen) debe
     caer en `grade_min`/`grade_max`; un vídeo sin rango vale como genérico pero va después de
     uno que lo declara; materia del examen antes que genérico; solo los que el alumno puede
     abrir (aula donde está matriculado). **No se afloja el grado**: mejor ningún vídeo que uno
     de otra edad.
  3. Si no hay nada, la cadena habitual del catálogo (`recursoSugerido`) o la plantilla.
- **Dónde aparece:** la recomendación de tipo `resource` (campo `resource.source`: `teacher` o
  `catalog`) y el campo `video` del chat y de `GET /exam-attempts/{id}/recommendations`, que
  ahora lleva también `title` y `source`.
- **Enlaces vivos** (`App\Services\AI\EnlaceDisponible`): antes de entregar **cualquier**
  enlace —del docente, del catálogo o propuesto por el modelo— se comprueba que responde.
  - *Roto:* 404/410; vídeo de YouTube borrado o privado (se usa `oembed`, porque la página de
    YouTube da 200 aunque el vídeo no exista); dominio fuera de la lista blanca; redirección que
    acaba fuera de ella (el sondeo no sirve para hacer consultar direcciones internas).
  - *Sin veredicto* (tiempo agotado, sin red, 5xx, 403/429 de antibots): **se da por vivo**, para
    que una caída pasajera de YouTube no deje al alumnado sin recursos; se guarda solo 60 s.
  - Si el primero está roto se prueba el siguiente (hasta 3 del catálogo, 5 en vídeos); si la URL
    del modelo está rota se descarta y se pasa al catálogo.
  - Veredicto **cacheado** (`ai_resources.link_check`: vivo 6 h, roto 15 min, sin veredicto 60 s;
    `timeout` 3 s). `AI_LINK_CHECK=false` lo apaga; en `phpunit.xml` está apagado para que la
    suite no use red.
- **Tests:** `AI/EnlacesDeApoyoEnRecomendacionesTest` (10) y `AI/EnlacesVivosYVideoPorEdadTest`
  (15).
- **Frontend (F22):** campo `support_resources` en el formulario del examen; mostrar la
  recomendación `resource` con `source`, y el `video` con su `title`.

---

### ✅ Calendario
- CRUD completo
- **Al activar un examen se crea solo un evento por aula destino** (`Exam::publicarEnCalendario()`, tipo `exam`, a nombre del docente del examen): título «Examen: …», descripción = materia. Empieza en `available_from` (o ahora) y acaba en `available_until` (o, sin él, tras `duration_minutes`). El alumnado lo ve por su matrícula vigente en el aula (`CalendarEvent::scopeVisibleTo()`). Si el aula ya tiene un evento de ese examen —p. ej. uno que el docente puso a mano— no se duplica. Las fechas son informativas: quien decide si se puede abrir sigue siendo `available_from`, aplicada por la API
- Tests: `Exams/ExamenEnElCalendarioTest` (6)
- Ruta: `/api/calendar-events`

---

## 3. Brechas encontradas vs documento TFG

Las imágenes del documento `CTFG-DOC-18_Guia_para_Informe_Final_TFG 2025.docx` describen los siguientes flujos que han sido parcialmente o totalmente implementados:

---

### 3.1 Diagrama de secuencia del examen (image5)

| Paso | ¿Implementado? | Notas |
|------|---------------|-------|
| Crear examen (draft/programado) | ✅ | |
| Notificar disponibilidad al estudiante | ✅ | **03/10/2026 (O1).** Al pasar a `active`, el job `NotificarExamenDisponible` deja un aviso en la app (`notifications`, tipo `exam_available`) a los miembros vigentes de los grupos destino con cuenta activa. Sin correo: el alumnado tiene 6–12 años. Endpoints `GET /api/notifications`, `PATCH /api/notifications/{id}/read`, `POST /api/notifications/read-all`. Requiere `queue:work` |
| Iniciar examen (EnProgreso) | ✅ | `started_at` registrado |
| Temporizador activo | ✅ | `duration_minutes` validado en submit con 30 s de gracia |
| Pausar examen | ✅ | `PATCH /attempts/{id}/pause` — registra `paused_at` |
| Reanudar examen | ✅ | `PATCH /attempts/{id}/resume` — acumula `total_paused_seconds` |
| Enviar examen (Enviado) | ✅ | `submitted_at` registrado |
| Calificar automáticamente | ✅ | MC y TF auto-graded; SA/Essay → needs_review |
| Mostrar resultados | ✅ | |
| IA genera recomendaciones personalizadas | ⚠️ | OpenAI **solo** en regenerate; plantillas estáticas en el submit automático, que es el camino por defecto. Ver [§3.6](#36-el-tutor-lo-que-hace-vs-lo-que-el-informe-dice) nº 1 |

---

### 3.2 Tutor IA conversacional (image11)

**Lo que existe:**
- `POST /api/ai/tutor/chat` — chat con historial por sesión, contexto del estudiante (perfil + progreso por materia)
- Modos `ask` / `explain` / `practice` + `topic` — cubren «no entendí» y «quiero practicar» de [173]
- `GET /api/ai/tutor/diagnosis` — resumen IA del progreso
- `GET /api/ai/tutor/sessions` — historial de sesiones paginado
- `PATCH /api/ai/tutor/sessions/{id}/end` — cerrar sesión
- **Modo asíncrono (O7, 03/10/2026):** POST /ai/tutor/chat con `"async": true` responde 202 sin esperar a OpenAI; el job `ResponderTutor` genera la respuesta en la cola y la anexa a la sesión, y el frontend la recoge con `GET /api/ai/tutor/sessions/{id}` (`awaiting_reply`). Un mensaje a la vez (409 si hay otro en camino); una marca de más de `async_stale_seconds` (120 s) no bloquea. Sin `async` el chat sigue siendo síncrono, así que no rompe a ningún cliente. Diagnóstico y `/ai/generate` siguen síncronos: son llamadas sueltas, no una conversación.
- `learning_style` en perfil del estudiante adapta el prompt del tutor
- Historial persistido en `ai_chat_sessions.messages` (JSONB, max 60 mensajes)
- `POST /api/ai/generate` — prompt libre → respuesta OpenAI
- `POST /api/exam-attempts/{id}/recommendations/regenerate` — recomendaciones post-examen

**Lo que falta:**
- [ ] Carga automática del diagnóstico al iniciar sesión del tutor (hoy es una llamada aparte que dispara el frontend)
- [x] ✅ **03/10/2026 (O2): el estilo decide la forma de la respuesta.** Instrucción de formato por estilo en chat y diagnóstico (`config/openai.php` → `tutor.formato`, resuelta por `FormatoPorEstilo`): `visual` pasos y esquemas de texto, `auditivo` texto para leer en voz alta (sin tablas, viñetas ni emojis), `lector` idea principal + lista + definiciones. Las respuestas de `POST /ai/tutor/chat` y `GET /ai/tutor/diagnosis` llevan `presentation` (`visual`/`auditivo`/`lector`/`null`) para que el frontend sepa cómo mostrarla. Generar imágenes o audio se descartó (coste, moderación con menores y backend sin capa de presentación). **Vídeo de apoyo (03/10/2026):** el docente puede poner, opcional, un `video_url` de YouTube al crear o editar el examen (`app/Rules/UrlDeVideo.php`, dominios en `config/ai_resources.php` → `video_domains`). El tutor lo entrega en el campo `video` (`{url, exam_id, exam_title}`) al alumnado `visual` y `auditivo` (`openai.tutor.video_para_estilos`): en `POST /ai/tutor/chat` cuando la conversación es sobre ese examen, y en `GET /exam-attempts/{id}/recommendations`. El enlace **nunca lo propone el modelo**: con menores, la lista blanca solo garantiza el dominio, no el contenido. Texto original: Generación de ejemplos por tipo de aprendizaje (gráficos/audio alternativo) — el estilo condiciona el *tono* del prompt, no el *formato* de la respuesta, que siempre es texto
- [x] ✅ **Resuelto el 13/09/2026 (D5)** — tabla `ai_tutor_incidents` + `GET /api/platform/ai-tutor-metrics`. Texto original: Registro de incidencias del tutor: los bloqueos por PII o enlace no permitido solo dejan `Log::warning`, sin tabla ni contador (ver §9.3)

> **Corregido el 08/08/2026:** este apartado listaba «flujos interactivos estructurados»
> como pendiente mientras la [sección 5](#-brechas-vs-tfg--completado-09052026) los daba
> por hechos desde el 09/05/2026. Existen: son los modos `mode`/`topic` y el endpoint de
> diagnóstico.

---

### 3.3 Casos de uso (image10)

| Caso de uso | Rol | Estado |
|-------------|-----|--------|
| Ver Exámenes | Estudiante | ✅ |
| Realizar Examen | Estudiante | ✅ |
| Ver Resultados | Estudiante | ✅ |
| Iniciar Sesión | Todos | ✅ |
| Consultar IA Tutor | Estudiante | ⚠️ Chat contextual con historial; faltan flujos guiados |
| Ver Progreso | Estudiante | ✅ |
| Acceder Calendario | Estudiante | ✅ |
| Solicitar Recursos | Estudiante | ✅ |
| Gestionar Estudiantes | Profesor/Admin | ✅ |
| Crear Exámenes | Profesor/Admin | ✅ |
| Asignar Grupos | Profesor/Admin | ✅ |
| Ver Analíticas | Profesor/Admin | ✅ |
| Generar Reportes | Profesor/Admin | ✅ |
| Configurar Sistema | Admin | ✅ `GET/PUT /api/system/config` (añadido 26/06/2026) |
| Revisar Resultados | Profesor/Admin | ✅ |

---

### 3.4 Modelo de datos (image3)

El diagrama ER del documento muestra una entidad **`StudentSubject`** (inscripción explícita estudiante-materia). **Se implementó el 09/05/2026** (`student_subjects`, con `enrolled_at` y unicidad `(student_user_id, subject_id)`), pero el informe **no la documenta** como entidad. Ver `ANALISIS_MODELO_DATOS_TFG.md` §9.3, que la lista junto a `AiChatSession` entre las entidades ausentes del diagrama de clases.

---

### 3.5 Las relaciones: informe vs. sistema (revisado 08/08/2026)

Contraste hecho sobre `database/sql/01_schema.sql` (artefacto generado), los modelos
Eloquent y `ANALISIS_MODELO_DATOS_TFG.md`. **Lo relevante es que las cifras que ese
documento lleva al informe se quedaron desfasadas al aplicarse su propia migración.**

#### Cifras reales, para la figura de modelo de datos del informe

| Magnitud | Decía `ANALISIS_MODELO_DATOS_TFG.md` §9.2 | Real al 08/08 (tras H1 y H8) | Real al 03/10/2026 |
|---|---|---|---|
| Claves foráneas | 42 | 47 | **56** (+1 de `notifications`, framework) |
| Entidades | 17 | 15 | **17** |
| Tablas pivote | 4 | 4 | **4** |

> **Revisado el 03/10/2026.** Desde el 08/08 se sumaron dos entidades —`teacher_assignments`
> (+4 FK) y `ai_tutor_incidents` (+3 FK)— y dos FK en tablas existentes:
> `ai_recommendations.attempt_id` y `study_resources.subject_id`. Que vuelva a haber
> 17 entidades es coincidencia: no son las 17 que decía §9.2. Desglose por migración en
> §1.1 de `ANALISIS_MODELO_DATOS_TFG.md`.

- Las 42 eran el conteo **previo** a `align_fk_constraints_with_tfg_model`, que añadió 3;
  el 08/08 se añadieron 2 más (H8). §2 de aquel documento sí acierta al decir «36 en el
  boceto, 42 en la implementación» como foto histórica; §9.2 lo repetía como si fuera el
  estado actual. **Ya corregido allí.**
- **21 tablas de dominio** = 17 entidades + 4 pivotes (`group_students`, `exam_targets`,
  `student_answer_options`, `student_subjects`). Aparte, 6 de framework: `migrations`,
  `jobs`, `failed_jobs`, `password_reset_tokens`, `personal_access_tokens` y `notifications`
  (03/10/2026, O1; su FK `notifiable_id → users` es la 57.ª).
- 18 tienen modelo Eloquent (las 17 entidades + `StudentSubject`); 3 pivotes no lo tienen.

Reproducible:

```bash
grep -c "ADD CONSTRAINT .* FOREIGN KEY" database/sql/01_schema.sql   # 57 (56 dominio + 1 notifications)
grep -c "^CREATE TABLE public\." database/sql/01_schema.sql          # 27 (21 + 6)
```

#### Lo que sí se sostiene

**6 FK apuntan a `students(user_id)`** (`ai_chat_sessions`, `ai_recommendations`,
`exam_attempts`, `group_students`, `student_progress`, `student_subjects`). La
corrección del «grupo A» aguanta.

#### Coherencia de tenant — cerrada el 08/08/2026 (H8)

Hay **18 columnas `institution_id`**, y hasta esta sesión no eran homogéneas: dos sin FK
ninguna (`exam_attempts`, `student_progress`) y dos con `NO ACTION` mientras el resto
cascadeaba (`students`, `group_students`). Las cuatro venían de lo mismo: la migración de
alineación se ciñó a lo que declaraba el boceto del TFG, y el boceto no las cubría.

Estado final: **las 18 con FK**, 17 en `CASCADE` y solo `users.institution_id` en
`SET NULL` — deliberado, dar de baja un centro no borra a las personas.
**Al 03/10/2026 son 20** (se sumaron `teacher_assignments` y `ai_tutor_incidents`, ambas
en `CASCADE`): 19 en `CASCADE` y `users` en `SET NULL`.

Las dos que pasaron a `CASCADE` eran **inalcanzables** (no hay `DELETE /institutions`,
solo `toggle`). Se arreglaron por eso precisamente: el día que ese endpoint exista,
`NO ACTION` en `students` habría dado un 500, que es el fallo de abril otra vez.

En cambio **sí estaba vivo** el caso hermano de autoría, corregido el 08/08/2026 (H1):
`study_resources.created_by` era la última FK a `users(id)` en NO ACTION, y hacía que
`DELETE /api/users/{id}` devolviera **500** para cualquier docente que hubiera subido un
recurso. Mismo punto ciego que los 500 de abril: el escenario de prueba no montaba la
fila que rompe.

#### Relaciones declaradas que el código no usaba

`ai_chat_sessions.exam_id` estaba en la migración, en `$fillable`, en la relación
`exam()` y en el listado de sesiones, pero **ninguna ruta la escribía**: siempre NULL.
`ANALISIS_MODELO_DATOS_TFG.md` §3.4 la presenta al informe como relación real del
sistema. **Cableada el 08/08/2026** (H4): `POST /ai/tutor/chat` acepta `exam_id`.

#### Relaciones Eloquent que faltan respecto a las FK → ✅ cerrado el 03/10/2026 (O8)

Cada FK del esquema tiene ahora su `belongsTo` (eran **9** modelos sin `institution()`, con
`StudentSubject`, más `AiRecommendation::attempt()` y `AiTutorIncident::student()/session()`),
e `Institution` y `Subject` declaran un `hasMany` por cada FK que les apunta. Lo vigila
`tests/Feature/Db/EloquentRelationsMatchFksTest.php`, que lee `pg_constraint` y falla si una
FK nueva no tiene relación. Texto original, para contexto:

No son fallos, pero si el diagrama de clases (§9.3 de aquel documento) se dibuja
leyendo los modelos, saldrá incompleto:

- `Student`, `AiChatSession`, `AiRecommendation`, `StudentAnswer`, `StudentProgress`,
  `Question`, `QuestionOption` y `ExamAttempt` tienen FK a `institutions` sin
  `belongsTo(Institution::class)`.
- `Institution` declara 4 `hasMany` de las 12 relaciones que le apuntan.
- `Subject` solo declara `hasMany(Exam::class)`.

---

### 3.6 El tutor: lo que hace vs. lo que el informe dice

La brecha más grande del proyecto, y la que peor se defiende si no se aborda de frente:
el tutor IA es el diferenciador del TFG.

| # | El informe dice | El sistema hace | Estado |
|---|---|---|---|
| 1 | [122][222][255][736] el tutor analiza los resultados y genera recomendaciones personalizadas | La entrega deja plantillas y, al abrir los resultados, un job de cola las sustituye por el análisis del modelo | ✅ Resuelto el 13/09/2026 (D1, opción a) |
| 2 | Figura 10 y [263]: «recursos personalizados» | Era el recurso más reciente del centro, igual para todos | ✅ Corregido (H3) y afinado con `subject_id` el 13/09/2026 (D2) |
| 3 | [173] «prohibirá datos personales» · [394] anonimización, Ley 8968, menores | El `full_name` del alumno viajaba en cada prompt a OpenAI | ✅ Corregido (H2) |
| 4 | [173] materiales externos «mediante una lista blanca» | La lista blanca no cubría el texto libre del chat | ✅ Corregido (H2) |
| 5 | [173] docentes con «solo métricas agregadas» y «reportes anónimos» | `tutor-usage` devolvía al docente un top 10 de alumnos **con nombre** | ✅ Corregido (H5) |
| 6 | [173] «registrará incidencias» + criterio «>75 % de mensajes que superen validación» | Tabla `ai_tutor_incidents` y métrica de plataforma para el superadmin | ✅ Resuelto el 13/09/2026 (D5) |
| 7 | [171] ítems con «tema, indicador y dificultad» · [222] «indicadores curriculares» | `questions` tiene `topic`, `indicator` y `difficulty`; el diagnóstico y el reporte al docente agregan por tema | ✅ Resuelto el 13/09/2026 (D2) |
| 8 | [397] el sistema avisa de que la sugerencia viene de un modelo automatizado | `ai_notice` viaja en la respuesta del chat y del diagnóstico | ✅ Resuelto el 13/09/2026 (D4) |
| 9 | [173] recomendaciones «breves (2–4 oraciones)» | System prompt: «máximo 4 párrafos», 600 tokens (800 en práctica) | 🟡 Redacción |
| 10 | [222] «modelos GPT-4 (variante ligera)» | `gpt-4o-mini`, que es variante de GPT-4o, no de GPT-4 | 🟡 Redacción |

> **Con el criterio de esta sesión, siete de las diez se resuelven escribiendo.** «Manda el
> sistema» quiere decir que los nº 1, 6, 7, 9 y 10 se cierran ajustando el informe, no el
> código — están recogidos como correcciones concretas en `ANALISIS_MODELO_DATOS_TFG.md`
> §10.2. Quedan dos que **no** conviene resolver así:
>
> - **nº 8 (aviso de IA).** Resuelto el 13/09/2026 (D4): viaja en la respuesta, como campo
>   `ai_notice`. Se eligió el sistema y no el frontend porque el compromiso de [397] es del
>   sistema: el día que haya una app móvil o un segundo cliente, nadie tiene que acordarse
>   de repetir el rótulo. El texto vive en `openai.tutor.notice`, ajustable por entorno.
> - **Expiración de sesión** (§9.3): el informe pide 60 min y hay 12 h. Son cuentas de
>   menores en equipos posiblemente compartidos del centro. Aquí es más defendible bajar
>   la variable que relajar el requisito escrito.

**Sobre el nº 1 — decidido el 13/09/2026: opción (a), diferirlo a la cola.** Meter una
llamada a OpenAI de varios segundos dentro de la transacción del submit ataría un worker
de Octane justo en el pico real del sistema (todos los alumnos entregan a la vez), que es
lo que `ANALISIS_CONCURRENCIA.md` pide evitar. La salida fue diferirla, **con el
disparador puesto en la consulta de resultados y no en la entrega**: así el pico queda
intacto y solo se paga API por el alumno que va a leer el análisis.

Implementado en [§2 Recomendaciones IA](#-recomendaciones-ia). Lo que hizo falta:
`attempt_id` y `generated_by` en `ai_recommendations`, `ai_recommendations_status` en
`exam_attempts`, el job `GenerateAiRecommendations` y el endpoint
`GET /exam-attempts/{attempt}/recommendations`. Con esto **el informe ya no hay que
reescribirlo en este punto**: describe lo que el sistema hace.

**Sobre el nº 7 — decidido el 13/09/2026 (D2): se añadieron las columnas.** `questions`
tiene ahora `topic`, `indicator` y `difficulty`, y `study_resources` tiene `subject_id`.
Con eso existen el diagnóstico por tema, el reporte de «temas a reforzar» para el docente
([173]) y el recurso acotado a la materia que el alumno falló. Detalle en
[§2 Metadatos curriculares](#-metadatos-curriculares-y-dominio-por-tema).

---

## 4. Bugs activos

> ✅ Todos los bugs identificados hasta el 09/05/2026 han sido corregidos.  
> Ver detalle completo en `INFORME_BUGS_ABRIL_2026.md`.

### Sesión 10/10 – 25/11/2026 — Ajustes de cierre

Registro de lo que se corrigió o endureció después de la última actualización de este documento. Cada
punto tiene test; ninguno cambió una decisión anterior.

1. **El worker de Octane moría con 500 bajo carga (12/10).** `RegistraPeticionesLentas` llamaba a
   `DB::listen` en cada petición y Laravel no permite quitar un oyente: con el despachador vivo tanto
   como el worker, cada uno seguía acumulando las consultas de **todas** las peticiones siguientes y la
   memoria crecía de forma cuadrática hasta agotar los 128 MB. Ahora el oyente se registra **una vez por
   despachador** y la lista se vacía al terminar cada petición. Lo vigila `PeticionesLentasTest`.
2. **Un intento sin enviar quedaba abierto para siempre (13/10).** Si el alumno cerraba la pestaña o perdía
   la conexión con el tiempo agotado, el intento no se entregaba y su nota no existía. Ahora el
   frontend autoguarda un borrador (`PUT …/draft`) y el comando `exams:cerrar-intentos-vencidos`
   —programado cada minuto en `routes/console.php`— lo entrega por el mismo camino que la entrega del
   alumno (calificación, progreso y recomendaciones), con `lockForUpdate` para que, si el alumno envía a
   la vez, gane su entrega. Lo no guardado cuenta en blanco. Tope de **200 intentos por pasada**.
   Tests: `EntregaAutomaticaDeIntentosTest`, `SincronizarEstadoExamenesTest`.
3. **Una respuesta corta podía quedar con nota contradictoria (13/10).** `review` aceptaba «correcta» con
   0 puntos o «incorrecta» con puntos. Ahora los puntos los decide el servidor (todos o ninguno) y un valor
   enviado por el cliente que no coincida devuelve 422. Test: `RevisionRespuestaCortaTest`.
4. **Retirar una asignación docente dejaba al docente sin alcanzar a alumnos cuyas entregas debía corregir
   (19/10).** Ahora responde 409 con la lista `data.retenidas` (grupo, materia, número de exámenes) hasta que
   esos exámenes se eliminen o reasignen. Tests: `TeacherAssignmentsTest`, `CacheDelCatalogoTest`.
5. **El correo podía colgar al worker (13/10).** En DigitalOcean los puertos 25/465/587 están bloqueados y
   un SMTP bloqueado no falla: espera hasta que el worker mata el job. Se eliminó el SMTP; solo existen los
   mailers `resend`, `log` (local) y `array` (tests), y en producción se deja constancia en el log
   (`Log::critical`) si falta `RESEND_KEY` o el mailer no es `resend`. Test: `MailSoloResendTest`.
6. **El healthcheck dependía de CDN externos (11/10).** La página de salud del framework cargaba fuentes y
   Tailwind desde fuera. `GET /up` devuelve ahora el texto `OK` (lo que Coolify compara) sin consultar la base.
7. **La imagen de producción corría como root (21/10).** Ahora corre como el usuario `app` (uid 10001); el código
   queda de solo lectura y solo `storage`, `bootstrap/cache` y el estado de Caddy son escribibles. El script de
   Octane se copia en la construcción porque `public/` ya no es escribible. Test: `ImagenDeProduccionTest` (no es root, puertos sin privilegios, PHP con el parche de PHP2Shell).
8. **Los enlaces de recursos de estudio rechazaban sitios legítimos (22/10).** La lista de dominios educativos
   es para filtrar lo que **inventa la IA**; al docente se le exige solo `http` o `https` (no `javascript:` ni
   `data:`). Test: `StudyResourcesTest`.
9. **Fugas de información entre docentes en el catálogo (22/10).** `exams_count` de cada materia contaba los
   exámenes del centro entero; ahora, para un docente, solo los suyos (`Subject::conExamenes`). Test:
   `StaffOverviewTest`.
10. **Gasto de IA sin tope (11/10).** Sin límite diario, 500 estudiantes podían generar un número ilimitado de
    llamadas a OpenAI. Tutor: `OPENAI_TUTOR_DAILY_LIMIT` (5); personal docente: `OPENAI_DOCENTE_DAILY_LIMIT`
    (30); «Redactar con IA» el análisis de un examen: `OPENAI_ANALYSIS_AI_PER_EXAM` (2). Cuenta lo que llega al
    modelo, no lo rechazado ni las respuestas de reserva; el día es el del colegio, no el de UTC.
    Tests: `CuotaDiariaDelTutorTest`, `CuotaDiariaDelPersonalTest`, `AnalisisGuardadoTest`.

Variables de entorno nuevas de este periodo (ya en `.env.example` y `deploy/coolify/*.env.example`):
`RESEND_KEY`, `OCTANE_WORKERS`, `OCTANE_PORT`, `REVERB_PUBLISH_HOST/PORT/SCHEME`, `OPENAI_TUTOR_DAILY_LIMIT`,
`OPENAI_TUTOR_DAILY_TZ`, `OPENAI_DOCENTE_DAILY_LIMIT`, `OPENAI_ANALYSIS_AI_PER_EXAM`, `OPENAI_VERIFICAR_CLAVE`,
`OPENAI_VERIFICAR_CLAVE_REINTENTO`, `EXAM_AUTO_SUBMIT_DELAY_SECONDS`, `DB_PERSISTENT` y `SLOW_REQUEST_MS`. Se retiran
las `MAIL_HOST/PORT/USERNAME/PASSWORD/SCHEME` y `REVERB_PORT` pasa de 8080 a 8180.

### Sesión 15/09/2026 — `OPENAI_MODEL` solo llegaba a uno de los tres caminos

`AiRecommendationService` y `AiController` leían el modelo de
`config('services.openai.model', 'gpt-4o-mini')`, y **`services.openai` no existe** en
`config/services.php`: la llamada devolvía null y caía siempre al literal. El tutor ya se
había pasado a `openai.model`, así que cambiar `OPENAI_MODEL` movía el tutor y dejaba las
recomendaciones y el prompt libre del docente en `gpt-4o-mini`, **sin un solo aviso** — un
`config()` con valor por defecto nunca falla.

No tenía efecto de seguridad y hasta hoy ninguno práctico, porque el defecto coincidía con
el modelo en uso. Lo habría tenido el día que suba el precio o salga un modelo mejor: el
cambio de entorno habría alcanzado a un tercio del gasto. Los tres leen ya `openai.model`,
que queda como única clave del modelo, y lo fija `tests/Feature/AI/ModeloConfigurableTest.php`
(4 casos: chat, diagnóstico, recomendaciones y `/ai/generate`).

### Bugs corregidos en sesión 21/04/2026

| # | Archivo(s) | Descripción | Estado |
|---|-----------|-------------|--------|
| B1 | `AiRecommendationController.php` | Filtro `where('type')` apuntaba a columna inexistente | ✅ |
| B2 | `Student.php` | Campo `year` faltaba en `$fillable` y `$casts` | ✅ |
| B3 | `AiRecommendation.php` | Campo JSONB `resource` sin cast `array` | ✅ |
| B4 | `AiRecommendation.php` | `recommendation_type` sin cast a enum PHP | ✅ |
| B5 | `ExamAttempt.php` | `grade_status` sin cast a enum PHP | ✅ |
| B6 | `StudentAnswer.php` | `review_status` sin cast a enum PHP | ✅ |
| B7 | `CalendarEvent.php` | `event_type` sin cast a enum PHP | ✅ |
| B8 | `ExamController.php` | Activar examen con `available_until` expirado no era rechazado | ✅ |
| B9 | `AiRecommendationController.php` | N+1 en `myRecommendations()`; query duplicada en `review()` | ✅ |
| B10 | `01_schema.sql` | `adecuacion_type` era `text` en DB pero ENUM en PHP | ✅ |
| B11 | `ExamGradingService.php` | Comparación de IDs `bigserial` mediante `(int)` | ✅ |
| B12 | `ExamGradingService.php` | `correct_answer_snapshot` nunca se escribía al calificar | ✅ |
| B13 | `app/Enums/CalendarTargetType.php` | Enum sin uso — eliminado | ✅ |
| B14 | `QuestionController.php` | `QuestionType::Essay` sin lógica de validación ni calificación | ✅ |

### Correcciones adicionales (29/04/2026)

| # | Archivo(s) | Descripción | Estado |
|---|-----------|-------------|--------|
| C1 | `student_answers` | `review_status` era `varchar` en DB — convertido a ENUM PostgreSQL nativo | ✅ |
| C2 | `TenantScoped.php` | Silencioso en HTTP sin tenant_id — ahora lanza `RuntimeException` | ✅ |
| C3 | `.env.example` | Faltaba `OPENAI_REQUEST_TIMEOUT=15` | ✅ |

### Correcciones y mejoras (09/05/2026) — Tests de integración Niveles 1-6

| # | Archivo(s) | Descripción | Estado |
|---|-----------|-------------|--------|
| D1 | `Exam.php` | Método `syncGroups()` agregado; usa `syncWithPivotValues` para pasar `institution_id` al pivot `exam_targets` (antes violaba NOT NULL) | ✅ |
| D2 | `ExamController.php` | `groups()->sync()` → `syncGroups()` en `store()` y `update()` | ✅ |
| D3 | `ExamGradingService.php` | `selectedOptions()->sync()` → `syncWithPivotValues(['institution_id'])` en pivot `student_answer_options` | ✅ |
| D4 | `ExamAttemptController.php` | IDOR en `show()` retornaba 403 en vez de 404; `diffInSeconds()` retornaba float (Carbon 3.x) — cast a `(int)` | ✅ |
| D5 | `SetTenantFromAuth.php` | Resuelve usuario vía `auth()->guard('sanctum')->user()` para funcionar antes de `auth:sanctum` | ✅ |
| D6 | `bootstrap/app.php` | `SetTenantFromAuth` prepended al grupo `api` para ejecutarse antes de `SubstituteBindings` | ✅ |
| D7 | `routes/api.php` | Eliminado middleware `tenant` redundante de las rutas (ahora en grupo `api`) | ✅ |
| D8 | `config/database.php` | `'timezone' => 'UTC'` agregado en conexión `pgsql` (evita desfase de 6h con server en UTC-6) | ✅ |
| D9 | `Student.php` | `->withTimestamps(false)` en `groups()` generaba columna vacía `""` en SQL de PostgreSQL — eliminado | ✅ |
| D10 | `routes/api.php` | Ruta literal `GET /students/me/subjects` movida antes de la paramétrica `/{student_user_id}/subjects` (evitaba que `me` matcheara como ID) | ✅ |
| D11 | `AiTutorService.php` | `Collection::takeLast()` no existe en Laravel — reemplazado por `take(-n)` | ✅ |
| D12 | `AnalyticsController.php` | Claves de respuesta renombradas: `average_score_percentage` → `average_score_pct`, `total_attempts` → `attempts_count`, `progress_by_subject` → `progress` | ✅ |
| D13 | `ReportController.php` | Clave `attempts` → `results` en respuesta de `examResults()` | ✅ |
| D14 | `InstitutionFactory.php` | Código `INST-####` solo tenía 10,000 variantes → colisiones intermitentes en suite completa. Ahora usa UUID de 8 chars (4 billones de variantes) | ✅ |
| D15 | `01_schema.sql` / migración | FKs de `exams`: `subject_id` → `ON DELETE CASCADE`; `created_by_teacher_id` → nullable + `ON DELETE SET NULL` | ✅ |

### Sesión 23/06/2026 — Bug de seeding + refactor de permisos

| # | Archivo(s) | Descripción | Estado |
|---|-----------|-------------|--------|
| E1 | `AuthController.php` | `student_code` se generaba con `substr($user->id, 0, 8)`. Al ser UUIDv7 (ordenado por tiempo) los primeros 8 hex son el prefijo de timestamp → colisión de la constraint `unique(student_code)` para estudiantes creados en la misma ventana de ~65 s. Ahora usa el UUID completo (único por usuario). Detectado sembrando 60 estudiantes con k6 | ✅ |
| E2 | `routes/api.php`, `AuthController.php` | `POST /register` pasa a **admin-only** (`auth:sanctum` + `role:admin`). Fuerza `institution_id` del admin, acepta `user_type` explícito (o lo infiere por email) y ya no devuelve token. El primer admin se crea con el seeder | ✅ |
| E3 | `routes/api.php` | Permisos de `/users` reorganizados: lectura (`index`/`show`) admin+teacher; mutaciones (`update`, `status`, `reset-password`, `delete`) **solo admin**. Antes un teacher podía borrar/editar a cualquier usuario, incl. admins | ✅ |
| E4 | `UserController.php` | `/users` no usaba `TenantScoped` (User es público en login) → exponía usuarios de otras instituciones. Añadido filtro por institución en `index` y guard 404 cross-tenant en `show/update/setStatus/destroy/resetPassword` | ✅ |
| E5 | `tests/`, `k6/seed_users.js` | Tests actualizados al nuevo flujo de register (+2 nuevos: requiere admin / requiere auth). Script k6 adaptado: login admin → alta con token + `user_type` | ✅ |
| E6 | `StudentController.php`, `PasswordSetupService.php`, `routes/api.php` | **Carga masiva mejorada:** ahora crea cuentas de usuario (columnas `full_name`/`email`) además de perfiles `Student`, y encola para cada nuevo usuario un correo para establecer su contraseña (fuera de la transacción). Todas las búsquedas de usuario filtran por institución del actor (cierra el IDOR cross-tenant). Normaliza celdas vacías (`''` → NULL) — corrige bug latente con `birth_date` vacío. `bulk-upload` pasa a **admin-only** por crear cuentas. Respuesta añade `users_created`, `emails_queued`, `email_failures`. +4 tests | ✅ |
| E7 | `.env`, `PasswordResetMail.php`, `ForgotPasswordController.php`, `emails/password-reset.blade.php`, migraciones `jobs`/`failed_jobs`, `01_schema.sql` | **Correos asíncronos (cola).** `QUEUE_CONNECTION=database` + tablas `jobs`/`failed_jobs`; `PasswordResetMail` ahora es `ShouldQueue` y se envía con `->queue()` → la request ya no se bloquea esperando al SMTP. **Requiere worker:** `php artisan queue:work`. De paso se corrigió un bug latente: la vista del correo era una copia del formulario de reset (usaba `$email`/`$token` no provistos) → fallaba al renderizar, pero el `try/catch` de `sendResetLink` lo ocultaba. Reescrita como email real con enlace a `password.reset.form`. El `Mailable` ahora arma la URL correcta desde el token | ✅ |
| E8 | `Factories/Students/StudentFactory.php`, `Factories/Admin/StudentFactory.php` | `student_code` de los factories pasó de `STU-####` (10⁴, flaky) a `STU-##########` (10¹⁰) — elimina colisiones de unicidad intermitentes al crear muchos estudiantes en la suite | ✅ |
| E13 | `composer.json/lock`, `Dockerfile`, `.dockerignore`, `DEPLOY_COOLIFY.md`, `routes/console.php` | **Preparación de despliegue (DO + Coolify).** (4) `composer.json` desincronizado corregido: `phpspreadsheet` `^2.4`→`^5.4` (coincide con el lock real 5.4.0). (5) `laravel/octane ^2.17` añadido al lock (framework intacto en v12.24 vía `-m`). (6) `Dockerfile` (FrankenPHP + Octane, opcache+JIT), `.dockerignore` y guía `DEPLOY_COOLIFY.md` (app + worker `queue:work` + scheduled `schedule:run` + migrate post-deploy + region SFO3 + session pooler 5432 + `BCRYPT_ROUNDS=10`). **Nota:** octane no se extrae en local por un bloqueo del indexador/antivirus de Windows en `vendor/`; el contenedor (Linux) lo instala sin problema. | ✅ |
| E12 | comando `schema:dump-sql`, `01_schema.sql` (regenerado), migración `fix_pivot_uuid_defaults_and_obsolete_check`, 3 tests | **Causa de fondo resuelta: fuente única de verdad.** `database/sql/01_schema.sql` (que cargan los tests) pasa a ser un **artefacto GENERADO** desde la BD real (= migraciones) con `php artisan schema:dump-sql` (pg_dump + limpieza). Ya no puede divergir de las migraciones. Alinear ambos destapó **3 bugs reales de prod** que el SQL a mano ocultaba: (1) pivotes `group_students`/`exam_targets`/`student_answer_options` sin `DEFAULT gen_random_uuid()` en `id` → insert sin id fallaba; (2) `review_status` con CHECK obsoleto `('auto_graded','needs_review')` sin `reviewed` (leftover de C1) → revisar respuesta daba 500; (3) `group_students.institution_id` NOT NULL (integridad de tenant) que los tests omitían vía `attach()`. **Workflow:** cambiar esquema con migración → `migrate` → `schema:dump-sql` → commit de ambos. Requiere `PG_DUMP_PATH` en `.env`. | ✅ |
| E11 | migración `convert_enum_columns_to_native_pg_enums` | **Auditoría completa de enums.** 9 de 12 columnas enum eran `varchar` en la BD real (migraciones usaban `$table->enum()` = varchar+CHECK; `01_schema.sql` usa enum PG nativo → **drift schema/migraciones**). Riesgo: valor inválido → 500 al hidratar. **Bug concreto encontrado:** `students.status` tenía CHECK `('active','inactive')` → `PATCH /students/{id}/status` con `suspended` (válido en la app) daba **500 Check violation**. Fix: migración que convierte las 9 columnas a enums PG nativos (set completo y correcto), quitando los CHECK heredados. 0 datos dañados en BD. Verificado: suspender alumno → 200, insert inválido rechazado. **Meta-causa:** los tests construyen el esquema desde `01_schema.sql` (correcto) y no desde migraciones, por eso pasaban en verde mientras la BD real fallaba | ✅ |
| E10 | datos BD, `CoreTablesSeeder.php`, migración `convert_recommendation_type_to_enum` | **Bug reportado (exámenes/recomendaciones): 500 al listar recomendaciones.** `GET /ai-recommendations` y `/ai-recommendations/me` daban `ValueError: "study_plan"/"support_resource" is not a valid backing value for enum AiRecommendationType`. Causa: el `CoreTablesSeeder` insertaba `study_plan`/`support_resource`, que no son valores del enum (`strength,weakness,resource,action`), y la columna era `varchar` (la migración original) en vez del enum PG → permitía colar basura que reventaba al hidratar el modelo. Fix: (1) datos corregidos (study_plan→action, support_resource→resource), (2) seeder corregido, (3) columna convertida a enum PG nativo → ahora un valor inválido falla en el INSERT. Detectado con el flujo completo de examen (start→submit→ver recomendaciones) | ✅ |
| E9 | `.env` (`DB_PORT`) | **Stress test (k6) detectó 500 intermitentes bajo carga.** La BD es Supabase vía pooler en modo *transaction* (`:6543`), que NO conserva prepared statements entre transacciones → `prepared statement does not exist`. Cambiado al pooler en modo *session* (`:5432`), que mantiene afinidad de conexión. (Nota: `EMULATE_PREPARES=true` también lo evita pero rompe los booleanos en PostgreSQL, así que se descartó.) **Pendiente de arquitectura para 200+ concurrentes** — ver sección de escalado | ✅ (dev) |

### Sesión 30/06/2026 — Onboarding local + colección Postman

| # | Archivo(s) | Descripción | Estado |
|---|-----------|-------------|--------|
| F1 | `postman/` (nuevo) | **Colección Postman de toda la API** para pruebas manuales / con el front. `generate_postman_collection.php` lee `php artisan route:list --json` y genera `NeoEduCore.postman_collection.json` (**93 endpoints en 15 carpetas**, todas las rutas) + `NeoEduCore.postman_environment.json` (base_url, credenciales del seeder, variables de ids) + `README.md`. Login guarda `{{token}}` solo; los `GET` de listado autocapturan ids (`exam_id`, `subject_id`, ...). Como se genera desde las rutas reales, no se desincroniza: al cambiar `routes/api.php` se regenera con un comando. | ✅ |
| F2 | Nota de arranque local (`composer run dev`) | Aclarado el onboarding para nuevos equipos: `composer run dev` = `php artisan serve` + `php artisan queue:listen` vía `npx concurrently`, por lo que requiere **`npm install`** una vez (trae `concurrently`). Para solo probar el front basta `php artisan serve` (como antes); el worker solo hace falta para correos async/jobs. Alternativa sin Node: los dos comandos en dos terminales. | ✅ |
| F3 | `AiOutputValidator.php`, `AiTutorService.php`, `AiTutorController.php`, `config/sanctum.php`, `routes/console.php`, `.env.example` | **Endurecimiento del chatbot IA (auditoría de acceso y datos).** Se confirmó que el tutor NO es accesible sin auth (401 `auth:sanctum` → 403 `role:student` → 403 chequeo de perfil en controlador) y que el aislamiento de datos es **estructural**: el prompt solo lleva datos del propio estudiante y `AiChatSession` es `TenantScoped` + filtrado por `student_user_id` (sin IDOR ni fuga cross-tenant, incluso ante prompt injection). Ajustes aplicados: (A) filtro PII afinado — el patrón de teléfono `[0-9]{7,15}` marcaba números normales de matemáticas/fechas → reemplazado por patrones de teléfono/DNI reales (prefijo `+`, 3 grupos con separador, o ≥10 dígitos), sin bloquear resultados ni rangos de años; (B) `getDiagnosis` ahora también pasa por `AiOutputValidator` (coherencia con `chat`); (C) `subject_id` del chat se valida scoped por tenant (422 si no pertenece a la institución); (D) tokens Sanctum ahora **expiran** (`SANCTUM_TOKEN_EXPIRATION_MINUTES`, 12 h por defecto) + `sanctum:prune-expired` diario en el scheduler. **+11 tests** (`tests/Unit/AI/AiOutputValidatorTest.php`: PII no bloquea números de matemáticas/rangos de años pero sí email/teléfono/documento; `Level4_AiTutorFlowTest`: chat requiere auth 401, `subject_id` de otro tenant → 422, mismo tenant → 200). Suite: **159/159**. | ✅ |

> **Nota (resuelta 31/07/2026):** al generar la colección se detectó que `GroupController::addStudents()` y `removeStudents()` existían pero **no estaban enrutados**. Ya lo están (`POST`/`DELETE /api/groups/{group}/students`) — ver sesión 31/07/2026, G4.

### Sesión 08/08/2026 (tarde) — Permisos: la relación docente↔estudiante, los roles y la matrícula

> Origen: explicar al usuario cómo estaba modelada la asignación estudiante-profesor. No era
> una auditoría — el hallazgo salió de leer el código para responder. Suite: **375/375**
> (antes 305). Tres migraciones aplicadas a producción (lotes 17, 18 y 19).

**Es el quinto hallazgo de seguridad por rol de la serie, y el más de fondo:** los anteriores
eran *campos de más en una respuesta*; este era **una relación que el modelo nunca llegó a
tener**, sustituida por una inferencia que resultaba ser auto-otorgable.

| # | Qué se encontró | Corrección |
|---|---|---|
| 1 | **No existía la relación docente↔estudiante.** Se derivaba de `exams.created_by_teacher_id` → `exam_targets` → `group_students`, y nada impedía apuntar un examen a un grupo ajeno: bastaba un **borrador** —invisible para el alumnado— para acceder al progreso, informes y recomendaciones de IA de cualquier grupo del centro | Tabla `teacher_assignments` (docente + grupo + materia), creada **solo por el admin**. Regla centralizada en el trait `AcotaAlDocente` |
| 2 | **Cuatro endpoints sin ninguna comprobación**: `reports/students/{id}/history`, `/summary`, `/strategies` y `analytics/students/{id}` resolvían el alumno acotando solo por institución. Cualquier docente leía el historial completo de cualquier alumno | Acotados en `ReportController::findStudent()`, con el usuario como parámetro **obligatorio** para que un endpoint nuevo no pueda omitirlo en silencio |
| 3 | **`GET /api/institutions` bajo `role:admin` y sin filtrar por institución**: el administrador de un centro listaba todos los centros del SaaS | Rol **`superadmin`**, externo a las instituciones. El admin de centro pierde toda ruta a `/api/institutions` |
| 4 | **El rol `parent` seguía sin rutas ni filas** desde el diseño original | Retirado del enum. Su hueco lo ocupa `superadmin` |
| 5 | **La carga masiva no matriculaba**: escribía `section` como etiqueta de texto y el alumno quedaba sin fila en `group_students` — invisible para todo docente y sin recibir exámenes | Columna **`aula` obligatoria**, que matricula al crear y traslada al actualizar |
| 6 | **`student_code` era único globalmente**: dos centros no podían numerar «EST-0001» cada uno | `UNIQUE (institution_id, student_code)` |
| 7 | La comprobación de duplicados de `student_code` **no coincidía con la constraint**, y en PostgreSQL una violación aborta la transacción entera: se **perdía el archivo de carga masiva completo** informando de un solo error de fila | Comprobación alineada con la constraint, con test de regresión que verifica que el resto del archivo sí se guarda |
| 8 | La cuenta se creaba **antes** de validar el `student_code`: una fila rechazada dejaba un usuario huérfano, sin perfil y con el correo consumido | Validación movida delante del alta |
| 9 | 🔴 **`ExamController::setStatus()` no tenía ruta.** El método existía entero —transiciones, «no publicar sin preguntas», «no activar si la ventana expiró»— pero no lo llamaba nadie, y `update()` no acepta `status`. Ningún examen podía salir de `draft`; como `Exam::scopeVisibleTo()` exige `active` para el alumnado, **el flujo central del sistema era inalcanzable por API**. Los 12 tests que necesitan un examen activo lo creaban con `Exam::factory()`, saltándose el endpoint, y `ExamsCrudTest` mandaba `status` en el `PUT` y pasaba en verde porque solo comprobaba el título | `PATCH /api/exams/{exam}/status` + `ExamStatusTransitionsTest` (12 casos, uno de ellos contra `GET /exams` como alumno para probar que el examen le llega solo al activarse) |
| 10 | Al publicar no se revalidaba la asignación: los grupos destino se fijan al crear el examen, pero es **al publicar** cuando llega al alumnado, y entre una cosa y otra el admin pudo retirarle el grupo al docente | `setStatus()` recomprueba `teacher_assignments` en las transiciones a `published` y `active` |

**Lo defendible en el informe** es el patrón, no la lista: la ausencia de una entidad en el
modelo de datos no es solo una omisión documental. El sistema la sustituye por lo que tenga a
mano, y lo que tenía a mano era controlable por la parte a la que había que limitar.

**Nota operativa:** `migrate:fresh` necesita `--drop-types` en local. Laravel borra las tablas
pero **no los tipos** de PostgreSQL, así que el enum `user_type` sobrevive de la corrida
anterior y la migración del superadmin falla con «sintaxis de entrada no válida para el enum».
La migración ya es idempotente ante eso, pero el comando correcto para regenerar el esquema es
`php artisan --env=testing migrate:fresh --drop-types --force`.

---

### Sesión 08/08/2026 — Contraste con el informe: integridad, privacidad del tutor y personalización

> Origen: revisión del `.docx` contra el código, centrada en **las relaciones** y en
> **qué hace el tutor de verdad**. El análisis completo, en [§3.5](#35-las-relaciones-informe-vs-sistema-revisado-08082026)
> y [§3.6](#36-el-tutor-lo-que-hace-vs-lo-que-el-informe-dice). Suite: **305/305** (antes 290).
>
> **Criterio fijado en esta sesión: manda el sistema construido; el informe se ajusta a
> él.** El esquema `schema de la base de datos.sql` deja de ser «la referencia» y pasa a
> ser un boceto inicial. Eso cerró de un golpe las decisiones que llevaban meses abiertas
> por no querer desviarse de aquel documento (H8), y convierte todo lo que queda del
> modelo de datos en **correcciones al informe**, recogidas en `ANALISIS_MODELO_DATOS_TFG.md`
> §10 con cita y número de párrafo.

| # | Archivo(s) | Descripción | Estado |
|---|-----------|-------------|--------|
| H1 | migración `study_resources_created_by_set_null`, `01_schema.sql`, `CascadeIntegrityTest` | **`DELETE /api/users/{id}` daba 500 con docentes que hubieran subido recursos.** `study_resources.created_by` era la última FK a `users(id)` en NO ACTION, y `UserController::destroy()` hace `$user->delete()` sin manejar violaciones de FK: la excepción de PostgreSQL salía tal cual. Misma familia que los 500 de abril (G10) y **mismo punto ciego**: `test_deleting_a_teacher_keeps_their_exams` monta exámenes para el docente, pero no recursos. Pasa a SET NULL, coherente con las otras dos FK de autoría (`exams.created_by_teacher_id` y `calendar_events.created_by`): dar de baja a un docente no debe destruir el material que dejó al centro ni quedar bloqueado por él. El modelo del TFG **tampoco** lo cubría —declara la FK sin `ON DELETE`, igual que la implementación—, así que la comparación de G10 no lo marcó: ambas partes coincidían en el mismo hueco. **+1 test**, verificado que falla sin el arreglo | ✅ |
| H2 | `AiTutorService.php`, `AiOutputValidator.php`, `AiRecommendationService.php`, `AiTutorPrivacyTest.php` | **🔒 El nombre del alumno viajaba a OpenAI, y la lista blanca no cubría el chat.** (a) `buildSystemPrompt()` y `getDiagnosis()` incrustaban el `full_name` en el prompt: el nombre real de un menor salía hacia un tercero en **cada turno** de conversación, contra [173] («prohibirá datos personales») y [394] (anonimización, Ley 8968). `AiOutputValidator` no lo veía: filtra PII en la **salida**, nunca en la entrada. Ahora solo viaja contexto pedagógico —grado, estilo de aprendizaje, dominio por materia— y el saludo personalizado lo pone el frontend. (b) `isUrlAllowed()` solo se aplicaba al JSON estructurado de las recomendaciones; un enlace escrito en prosa por el tutor llegaba intacto a un niño de primaria. `sanitize()` sustituye ahora los enlaces fuera de `config/ai_resources.php` por `[enlace no permitido]` y conserva el resto de la explicación. (c) De paso: los cuatro textos de `regenerateForAttempt` **no pasaban por ningún validador** y se guardaban crudos en `ai_recommendations`, de donde van al alumno, al reporte del docente y al PDF. **+5 tests**, verificado que fallan sin el arreglo | ✅ |
| H3 | `AiRecommendationService.php` | **El recurso «personalizado» era el mismo para todo el mundo.** `StudyResource::orderBy('created_at','desc')->first()`: el último subido al centro, sin mirar al alumno. Un estudiante de 2.º que reprobaba recibía el material de 6.º si era el más reciente, mientras la Figura 10 y [263] prometen recursos personalizados. Ahora filtra por el rango de grado del recurso (`grade_min`/`grade_max`, columnas que existían y nadie usaba) y prefiere dificultad `basic`, que es lo que corresponde en la rama de bajo desempeño. **Limitación de modelo, no de código:** `study_resources` no tiene `subject_id`, así que no se puede acotar por materia — ver §3.6 nº 7. **+1 test** | ✅ |
| H4 | `AiTutorController.php`, `AiTutorService.php`, `ApiSpec.php`, `Level4_AiTutorFlowTest` | **`ai_chat_sessions.exam_id` era una relación muerta.** Estaba en la tabla, en `$fillable`, en la relación `exam()` y en el listado de sesiones, pero ninguna ruta la escribía: siempre NULL — y `ANALISIS_MODELO_DATOS_TFG.md` §3.4 la presenta al informe como relación real del sistema. Documentar una relación muerta en el ERD es peor que no tenerla. `POST /ai/tutor/chat` acepta ahora `exam_id`, válido si el alumno **rindió** el examen o si hoy lo tiene disponible: `scopeVisibleTo` a secas no sirve porque exige activo y en ventana, que es justo lo que deja de ser el examen recién entregado — el caso de uso principal. **+2 tests** | ✅ |
| H5 | `ReportController.php`, `TutorStrategiesTest`, `Level5_AnalyticsReportsTest` | **`tutor-usage` no era un reporte anónimo.** Devolvía `top_students_by_usage`: top 10 de alumnos **con nombre y propio** y cuántos mensajes escribió cada uno. [173] limita al personal docente a «métricas agregadas» y pide «reportes anónimos»; identificar a menores por su comportamiento de uso no es ninguna de las dos cosas. El ranking queda **solo para admin**, que responde por los datos del centro y lo necesita para detectar abuso o coste desbocado; al docente le llegan los agregados. Misma frontera que ya aplicaba `ReportStrategyService`: el docente accede al artefacto *pedagógico*, no al rastro de la conversación. La consulta ni se lanza si quien pregunta no es admin. **+2 tests** | ✅ |
| H6 | `ExamAttemptController.php`, `AiRecommendationsTest` | **El cupo de regeneraciones no contaba generaciones.** Era `ceil($totalFilas / 4)` sobre todas las recomendaciones del par (examen, materia), con dos errores: `generateFromAttempt` guarda 1 o 2 filas según el porcentaje —no 4—, así que la división no medía nada real; y sin corte temporal un **segundo intento** del mismo examen nacía con el cupo del primero gastado, pese a que la documentación decía «por intento». Ahora se cuentan los `generated_at` distintos desde la entrega de ese intento, que sí equivale a una generación, sin tocar el esquema (`ai_recommendations` no tiene `attempt_id`). **+1 test** | ✅ |
| H8 | migración `complete_tenant_fk_coherence`, `01_schema.sql`, `CascadeIntegrityTest` | **Coherencia de tenant cerrada.** De las 18 columnas `institution_id`, dos no tenían FK (`exam_attempts`, `student_progress`) y dos estaban en `NO ACTION` mientras el resto cascadeaba (`students`, `group_students`). Las cuatro venían de que la alineación de G10 se ciñó al boceto del TFG, que no las declaraba, y la duda quedó anotada como **«coherencia del modelo vs. fidelidad al documento de referencia»**. Al fijarse que **manda el sistema y el informe se ajusta**, esa tensión desaparece y gana la coherencia. Ahora las 18 tienen FK: 17 en `CASCADE` y `users` en `SET NULL` (deliberado). Las dos nuevas cierran el mismo agujero de aislamiento multi-tenant que se tapó en otras tres tablas; las dos endurecidas son hoy inalcanzables (no hay `DELETE /institutions`) y se arreglan justo por eso — el día que exista, `NO ACTION` habría dado un 500. Migración con detección previa de huérfanos y `down()` real. **+3 tests**, incluido el borrado completo de una institución | ✅ |
| H7 | `ESTADO_Y_PENDIENTES.md` | **Auditoría del propio documento.** Afirmaba 243 tests (eran 290), se fechaba el 31/07 con secciones del 03/08 y 05/08, daba por pendientes cosas ya resueltas (PDF del backend, medición del reporte de 1.000 estudiantes, prueba de carga) y se contradecía consigo mismo en los flujos del tutor —§3.2 los listaba como pendientes y la §5 como completados desde el 09/05—. Además hablaba de «React/Next.js» como frontend, repitiendo el error del informe que este mismo documento manda corregir. Detalle en §3.5, §3.6 y en las notas de corrección en línea | ✅ |

### Sesión 31/07/2026 — Catálogo de materias, drift de esquema y reasignación masiva

| # | Archivo(s) | Descripción | Estado |
|---|-----------|-------------|--------|
| G1 | `SubjectController.php`, `routes/api.php` | **Catálogo de materias reservado al admin.** `GET /subjects` gana filtros `search` (ILIKE con comodines escapados) y `per_page` (1..100), y devuelve `exams_count` por materia. Las **cuatro mutaciones** (POST/PUT/PATCH/DELETE) pasan de `admin,teacher` a **admin-only**: el catálogo define la oferta académica y `DELETE` cascadea a exámenes → preguntas → intentos → respuestas. Doble guarda: middleware `role:admin` + helper `denyIfNotAdmin()` en el controlador, para no depender solo del cableado de rutas. Los `GET` siguen abiertos a admin/teacher/student. **+10 tests** | ✅ |
| G2 | migración `add_unique_subject_name_per_institution`, `01_schema.sql`, `SubjectFactory.php` | **Nombre de materia único por institución.** Índice funcional `UNIQUE (institution_id, lower(btrim(name)))`: pueden coexistir "Matemática 1er grado" y "Matemática 2do grado", pero no dos "Matemática" ni variantes por mayúsculas/espacios. La migración **aborta con la lista de duplicados** si los hubiera, en vez de fallar a medias. El controlador valida en espejo (422 legible) y la BD es la garantía ante carreras. `SubjectFactory` pasa a componer nombres con contador estático (antes sorteaba entre 5 fijos y habría colisionado). Aplicada en Supabase: 206 materias, 0 duplicados | ✅ |
| G3 | migración Sanctum original, `fix_personal_access_tokens_tokenable_id_to_uuid`, `SchemaIntegrityTest.php` | **Drift real corregido: `personal_access_tokens.tokenable_id`.** Era `uuid` en prod pero las migraciones generaban `bigint` (Sanctum usa `morphs()`; los users tienen PK uuid) → **cualquier entorno recién migrado tenía la auth rota**. Arreglo en dos capas: la migración original pasa a `uuidMorphs('tokenable')` (entornos nuevos) + migración correctiva **idempotente** (entornos rezagados; no-op si ya es uuid — verificado en prod: 427 tokens intactos). Nuevo `SchemaIntegrityTest` como guardián. Tras esto, el único drift entre `01_schema.sql` y las migraciones es el `ENABLE ROW LEVEL SECURITY` que pone Supabase, que es esperado | ✅ |
| G4 | `routes/api.php`, `GroupController.php`, `GroupStudentsTest.php` | **Pendiente cerrado: membresía de grupo enrutada.** `POST`/`DELETE /api/groups/{group}/students` (admin+teacher). De paso se corrigió un **bug latente**: `addStudents()` no pasaba `institution_id` en su `upsert`, y la columna es `NOT NULL` sin default → habría reventado en la primera llamada real. No se detectó antes porque el método nunca estuvo enrutado. **+7 tests** | ✅ |
| G12 | `Question.php`, `QuestionOption.php`, `Concerns/RevelaRespuestas.php`, `QuestionController`, `ExamController`, `ExamAttemptController`, `AnswerLeakTest.php` | **🔒 Filtración de respuestas correctas al estudiante — corregida.** Detectada al inspeccionar respuestas durante la prueba de carga: `is_correct` y `correct_answer_text` viajaban al alumno por **tres rutas**: `GET /exams/{id}/questions`, `GET /exams/{id}` y —la más grave— `GET /exams/{id}/attempts/{id}` **con el intento en curso**, es decir mientras se estaba examinando. La protección se puso en los **modelos** (`$hidden`), no en cada controlador, para que sea por defecto: un endpoint nuevo que cargue preguntas nace seguro. Admin y docente las recuperan con el trait `RevelaRespuestas`. De paso se corrigió que `allow_review_after_submission` **se ignoraba por completo**: la corrección del intento se devolvía siempre, incluso con el examen en curso y aunque el docente hubiera desactivado la revisión — con `max_attempts > 1` eso filtraba las respuestas para el intento siguiente. Ahora la respuesta incluye `meta.review_shown`. `$hidden` no afecta al acceso a atributos, así que la corrección de exámenes sigue intacta (cubierto por test). **+8 tests** | ✅ |
| G11 | `LoadTestSeeder.php`, `k6/exam_peak.js`, `k6/baseline_decompose.js`, `ReportController.php`, `AppServiceProvider.php`, `ANALISIS_CONCURRENCIA.md` | **Prueba de carga real y dos bugs que destapó.** Ejecutada con k6 contra una base local desechable (nunca producción). **Validado:** el throughput escala ×6,6 de 1 a 8 workers, bajo sobrecarga degrada encolando con **cero errores 5xx**, y la BD no es el cuello (~142 queries/s). **Bug 1 (crítico):** `RateLimiter::for` en `bootstrap/app.php` reventaba con *"A facade root has not been set"* al servir por HTTP — **habría tumbado toda la aplicación en producción**; los tests no lo detectaban porque arrancan la app por otra vía. Movido a `AppServiceProvider::boot()`. **Bug 2:** N+1 en la exportación CSV — `with()` + `cursor()` es incompatible (`cursor()` ignora el eager loading), así que cada fila costaba 2 queries extra. Con `lazy()`: **3.790 ms → 1.068 ms** con 1.000 estudiantes, salida idéntica. Esto **verifica el requisito del informe** «reporte de 1000 estudiantes en <5 s». **+1 test** de regresión | ✅ |
| G10 | migración `align_fk_constraints_with_tfg_model`, `01_schema.sql`, `CascadeIntegrityTest.php` | **Alineación del modelo relacional con el informe del TFG.** Comparadas las FK de `schema de la base de datos.sql` (TFG) contra la BD real: **33 divergencias en 3 grupos.** (1) **4 relaciones apuntaban a la tabla equivocada** — `exam_attempts`, `student_progress`, `ai_recommendations` y `group_students` referenciaban `users(id)` en vez de `students(user_id)`; comprobado que permitía **crear un intento de examen a nombre de un docente**. (2) **26 `ON DELETE` distintos**, con consecuencia grave y verificada: con contenido real, `DELETE /subjects/{id}`, `/groups/{id}`, `/exams/{id}` y `/users/{id}` devolvían **HTTP 500** y no borraban nada, pese a que la documentación afirmaba que cascadeaban — los tests no lo veían porque borraban entidades vacías. (3) **3 FK de `institution_id` ausentes** (`ai_recommendations`, `question_options`, `student_answers`): la columna existía sin restricción. Migración con detección previa de huérfanos (0 en producción) y `down()` que restaura el estado anterior; probada up→down→up. Se conservan las 2 divergencias deliberadas (`exams.created_by_teacher_id` SET NULL, `exams.subject_id` CASCADE). **+8 tests** que montan la cadena completa antes de borrar. Aplicada en Supabase; 65 estudiantes / 206 materias / 73 usuarios intactos | ✅ |
| G9 | `AiTutorService.php`, `bootstrap/app.php`, `routes/api.php`, `.env`/`.env.example`, `AiTutorEfficiencyTest.php` | **Contención del tutor IA (eficiencia y protección del flujo de examen).** (a) Limitador **global** `ai-global` por institución (120/min) en las 3 rutas que llaman a OpenAI — los throttle previos eran por usuario y no acotaban el total. (b) Contexto del estudiante (perfil+progreso del system prompt) **cacheado 5 min**: se releía en cada turno → **7→3 queries por turno**, −54 % en una conversación de 20. (c) **Escritura incremental del JSONB**: `update(['messages' => $todos])` reenviaba la conversación entera cada turno; ahora solo viaja el delta y PostgreSQL concatena y recorta con `||` → **748 bytes constantes**, antes crecía sin parar. (d) **Dos agujeros de configuración**: `OPENAI_REQUEST_TIMEOUT` no estaba en `.env` (regía el default de 30 s, no los 15 que afirmaba el comentario del código) y **`CACHE_STORE=array`**, que con Octane hace que **ningún** rate limiter sea global (contador por worker). Ambos corregidos; `CACHE_STORE` **hay que fijarlo también en Coolify**. **+7 tests** | ✅ |
| G8 | `ExamGradingService.php`, `QueryBudgetTest.php`, `ANALISIS_CONCURRENCIA.md` | **Corrector de exámenes por lotes.** El bucle de `gradeAttempt` acumula respuestas y opciones en memoria y hace **dos INSERT por lotes** al final, en vez de `create()` + `syncWithPivotValues()` por pregunta. **De `20 + 3·N` a 22 queries constantes** (~80 → 22 en un examen de 20 preguntas); capacidad de entrega **de ~27/s a ~97/s**. Al salir de Eloquent hubo que asumir a mano lo que hacía por nosotros: `id` con `Str::orderedUuid()` (la tabla no tiene DEFAULT), `institution_id` explícito (no corre el hook de `TenantScoped`) y `correct_answer_snapshot` serializado a JSON (no se aplica el cast). Inserción en lotes de 500 por el límite de parámetros de PostgreSQL, y respuestas antes que opciones por la FK. El test pasa de exigir coste marginal acotado a exigir **coste plano**. Suite intacta: 219/219 | ✅ |
| G7 | `Level7_AcademicCycleTest.php`, `QueryBudgetTest.php`, `ANALISIS_CONCURRENCIA.md` | **Test de integración del ciclo + estimación de concurrencia.** Nivel 7: recorrido end-to-end de la promoción de fin de año (catálogo admin-only → grupos 2026/2027 → historial → repitentes → promovidos vía `from_group_id` → alumnos nuevos → replan → reseteo → verificación de que el corte aguanta el ciclo siguiente) + aislamiento multi-tenant de los tres endpoints masivos. **59 assertions en 2 tests.** `QueryBudgetTest` mide queries por endpoint y actúa de guardia anti-N+1: exige que el coste sea **plano** respecto al volumen (3 vs 40 alumnos, 9 vs 120 inscripciones). **Hallazgo:** todos los endpoints son planos **menos el submit de examen**, que cuesta `29 + 3·N` queries (bucle de `ExamGradingService` con `create()` + `syncWithPivotValues()` por pregunta). Es el cuello de botella de concurrencia — análisis completo y palancas en `ANALISIS_CONCURRENCIA.md` | ✅ |
| G6 | migración `add_reset_at_to_student_progress`, `StudentProgressService.php`, `StudentProgress.php`, `BulkReassignmentService/Controller`, `01_schema.sql` | **Reseteo de progreso para repitentes — cierra el ciclo académico.** `POST /api/bulk/reset-progress` (admin-only). El punto no trivial: `recalcFromAttempts` promedia **todos** los intentos enviados sin corte temporal, y se dispara en cada submit de examen y en cada revisión de respuesta — así que poner el progreso a 0 sin más se desharía solo. Se añade `student_progress.reset_at` como **marca de corte** que el recálculo respeta. Los intentos y respuestas **no se borran** (historial académico íntegro), solo dejan de contar para el dominio actual; los posteriores al corte cuentan con normalidad. `overall_average` se recomputa; `exams_completed_count` y `last_activity_at` no se tocan (decisión deliberada, documentada). **+11 tests**, incluidos los dos que importan: el reseteo sobrevive a un recálculo, y un intento posterior al corte sí computa | ✅ |
| G5 | `BulkReassignmentService.php`, `BulkReassignmentController.php`, `routes/api.php` | **Módulo de reasignación masiva** (promoción de fin de año y correcciones en bloque). `POST /api/bulk/reassign-group` y `POST /api/bulk/reassign-subjects`, **admin-only** + `throttle:10,1`. El lote se define por `student_user_ids` **o** `from_group_id` (mutuamente excluyentes). Mover **cierra** la membresía anterior con `left_at` (conserva historial), recuenta `student_count` de origen **y** destino, y sincroniza `students.grade/section/group_code` (flag `sync_student_fields`). Materias con `mode` = `replace`/`add`/`remove`, altas idempotentes vía `insertOrIgnore`. Todo transaccional; los ids desconocidos vuelven en `skipped` sin abortar el lote. **+18 tests** | ✅ |

---

## 5. TODO priorizado

### ✅ Prioridad Alta — Completado (21/04/2026)

- [x] Validar `duration_minutes` en submit — `ExamAttemptRulesService`, 30 s de gracia
- [x] `'resource'` en fillable y cast array de `AiRecommendation`
- [x] Aplicar `randomize_questions` — `QuestionController::index()`
- [x] Actualizar `students.overall_average` y `exams_completed_count` — `syncStudentStats()`

---

### ✅ Prioridad Media — Completado (29/04/2026)

- [x] **Pausa y reanudación del examen**
  - `PATCH .../pause` y `.../resume`; tiempo de pausa descontado del deadline

- [x] **Campo `learning_style` en perfil del estudiante**
  - ENUM PostgreSQL nativo; adapta el prompt del tutor IA

- [x] **Tutor IA conversacional**
  - Chat con historial por sesión (`ai_chat_sessions`), contexto del estudiante, fallback amigable

- [x] **Historial de conversación del tutor**
  - Tabla `ai_chat_sessions` (messages JSONB); límite 60 mensajes almacenados

- [x] **Exámenes disponibles para el estudiante**
  - `GET /api/students/me/available-exams` — filtrado completo en BD con `withCount`

- [x] **Analíticas agregadas para profesor/admin**
  - `/analytics/institution`, `/analytics/subjects`, `/analytics/students/{id}`

---

### ✅ Optimizaciones de rendimiento — Completado (29/04/2026)

> Objetivo: soportar 200 usuarios concurrentes con tiempos de respuesta razonables.

- [x] **`ExamGradingService`** — eliminadas N queries en loop de corrección (opciones ya cargadas con eager load)
- [x] **`StudentProgressService::recalcFromAttempts()`** — AVG movido a SQL; ya no carga todos los intentos en RAM
- [x] **`StudentProgressService::syncStudentStats()`** — AVG de progreso movido a SQL
- [x] **`GroupController::addStudents()`** — loop de 2N queries reemplazado por 1 upsert (`INSERT ON CONFLICT`)
- [x] **`GroupController::recountStudents()`** — `COUNT + save()` reemplazado por `DB::table->update()` directo
- [x] **`AiTutorController::sessions()`** — columna `messages` JSONB excluida del listado
- [x] **`AnalyticsController::subjects()`** — `Subject::all()` reemplazado por `select('id','name')`
- [x] **`SubjectController::destroy()`** — `count() > 0` → `exists()`
- [x] **`QuestionController::destroy()`** — `count()` acotado con `limit(2)`
- [x] **Índices de rendimiento fase 2** — `idx_ai_recs_regen_filter`, `idx_answers_review_status`, `idx_attempts_grade_status`, `idx_chat_sessions_active`

---

### ✅ Brechas vs TFG — Completado (09/05/2026)

- [x] **Rate limiting en `/ai/generate`** — `throttle:20,1` agregado (era el único endpoint de IA sin throttle)
- [x] **Headers de seguridad HTTP** — middleware `SecurityHeaders` (X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy) aplicado a grupos `api` y `web`
- [x] **Código muerto eliminado** — `NameController.php` y `StoreNameRequest.php` borrados
- [x] **Flujos interactivos del tutor IA** — parámetros `mode` (`ask`/`explain`/`practice`) y `topic` en `POST /ai/tutor/chat`; nuevo `GET /ai/tutor/diagnosis` con resumen IA del progreso
- [x] **Adecuación curricular en exámenes** — `ExamAttemptRulesService` aplica tiempo extra: `acceso` → ×1.25, `evaluacion` → ×1.50
- [x] **Validación de output IA** — `AiOutputValidator` verifica longitud y patrones PII; aplicado en `AiController` y `AiTutorService`
- [x] **Whitelist de URLs en recursos IA** — `config/ai_resources.php` con dominios permitidos; validación en `StudyResourceController` (store/update) y en `AiRecommendationService::extractResource()`
  - ⚠️ **Estaba incompleto:** no cubría el texto libre del tutor, que es el canal por el
    que un enlace llega de verdad a un alumno. Cerrado el 08/08/2026 (H2)
- [x] **Métricas de uso del tutor** — `GET /reports/ai/tutor-usage` con total sesiones/mensajes, estudiantes únicos y top tipos de recomendación
  - El top 10 de estudiantes por uso es **solo admin** desde el 08/08/2026 (H5): con
    nombre y propio no era el «reporte anónimo» que promete [173]

---

### ✅ Prioridad Baja — Completado (09/05/2026)

- [x] **Validación de `subject_id` en ExamController**
  - `Rule::exists('subjects', 'id')` en `store()` y `update()`

- [x] **Endpoint de configuración del sistema**
  - `GET /api/system/config` — admin y teacher
  - `PUT /api/system/config` — solo admin
  - Campos: `timezone`, `language`, `logo_url`, `max_exam_duration`, `allow_registration`, `contact_email`
  - Almacenado como JSONB en `institutions.settings`; defaults en `Institution::$defaultSettings`

- [x] **`StudentSubject` — inscripción explícita a materias**
  - Tabla `student_subjects (institution_id, student_user_id, subject_id, enrolled_at)` con UNIQUE por par
  - Modelo `StudentSubject`, relación `Student::subjects()` (belongsToMany)
  - `GET /api/students/{id}/subjects` — listado (admin/teacher)
  - `POST /api/students/{id}/subjects` — inscribir (admin/teacher)
  - `DELETE /api/students/{id}/subjects/{subject}` — desinscribir (admin/teacher)
  - `GET /api/students/me/subjects` — mis materias (student)

---

### ✅ Tests de integración y cascada de eliminación — Completado (09/05/2026)

- [x] **Suite de integración completa** — 60 nuevos tests (Niveles 1-6) que cubren el flujo end-to-end, RBAC, ciclo de vida del estudiante, tutor IA, analíticas y configuración del sistema. Total: **142 tests, 423 assertions**.
- [x] **Cascada de eliminación en Subject** — `DELETE /subjects/{id}` elimina en cascada exámenes → preguntas → opciones → intentos → respuestas; también inscripciones y progreso. Antes bloqueaba si el subject tenía exámenes.
- [x] **Cascada de eliminación en Group** — `DELETE /groups/{id}` elimina membresías y asignaciones de examen en cascada. Antes bloqueaba si había estudiantes activos.
- [x] **Eliminación de User** — nueva ruta `DELETE /users/{id}` (admin). Revoca tokens y elimina en cascada el perfil student y toda su actividad. Los exámenes del profesor quedan con `created_by_teacher_id = NULL`.
- [x] **Migración de FKs** — `exams.subject_id ON DELETE CASCADE` y `exams.created_by_teacher_id ON DELETE SET NULL` (nullable). Antes ambos eran RESTRICT implícito.

---

### 📌 Pendientes abiertos (anotados 23/06/2026)

- [x] ~~**`AuthController::register` sin transacción**~~ → **Resuelto 26/06/2026.** `User::create` + `Student::create` envueltos en `DB::transaction()` (atómico, no quedan huérfanos). De paso `/students/me` degrada elegante (200 con `data:null` en vez de 404).
- [x] ~~**Rol `parent` sin superficie de API**~~ → **Cerrado 08/08/2026: el rol se retiró.** La decisión del 26/06/2026 fue conservarlo como reserva para un futuro portal de acudientes, sin auto-detección por email. Al revisar los roles se comprobó que seguía sin rutas, sin controladores y **sin una sola fila en producción**, así que documentarlo como «previsión de diseño» era describir una intención y no el sistema. Su hueco en el enum lo ocupa ahora `superadmin`, que sí cubre una necesidad real (ver más abajo).
- [x] ~~**`students/bulk-upload` confía en `user_id` sin verificar tenant**~~ → **Resuelto 23/06/2026 (E6).** Todas las búsquedas de usuario en bulk-upload ahora filtran por `institution_id` del actor.
- [x] ~~**Rutas de asignación de estudiantes a grupo sin enrutar (30/06/2026)**~~ → **Resuelto 31/07/2026 (G4).** Se optó por (a): `POST`/`DELETE /api/groups/{group}/students` enrutados para admin+teacher. Los métodos se mantienen porque cubren la asignación puntual a *un* grupo; el movimiento *entre* grupos lo cubre `/api/bulk/reassign-group`. De paso se corrigió el `institution_id` faltante en el `upsert`. **Ajustado el 08/08/2026: pasaron a admin-only** — si el docente puede meter estudiantes en el grupo que tiene asignado, amplía su propio alcance por el otro extremo de la cadena.

### 📌 Pendientes abiertos (anotados 03/08/2026)

> 📄 **Análisis completo en [`ANALISIS_MODELO_DATOS_TFG.md`](ANALISIS_MODELO_DATOS_TFG.md)** — comparación sistema↔informe, evidencia y lista accionable de correcciones al documento del TFG.

- [ ] **El informe del TFG describe un stack que no es el construido.** Afirma Node.js como capa de datos, Next.js en el frontend, autenticación JWT y despliegue en Render/Railway. La realidad es Laravel+Eloquent sin intermediario, React 19 + Vite, Sanctum y DigitalOcean/Coolify/Supabase. **4 correcciones críticas** — detalle y evidencia en `ANALISIS_MODELO_DATOS_TFG.md` §9.1.
- [x] ~~**El informe afirma exportación a PDF, que no existe**~~ → **Backend resuelto el 05/08/2026.** Los endpoints `summary` entregan las series de barras, líneas y pastel, y `history.csv` la exportación individual; el PDF lo compone el frontend (decisión de arquitectura en `ANALISIS_MODELO_DATOS_TFG.md` §9.8.1, con las dos alternativas implementadas y comparadas). **Queda fuera del backend:** que el frontend lo arme. Hasta entonces [215] sigue siendo parcialmente falsa a nivel de sistema.
- [x] ~~**El informe no tiene diagrama de modelo de datos**~~ → **Dibujados el 08/08/2026** en [`DIAGRAMAS.md`](DIAGRAMAS.md): ERD, aislamiento multi-tenant, clases, arquitectura, y los flujos de autenticación, examen, tutor IA, casos de uso y ciclo académico. Los 11 diagramas se validaron con el parser de Mermaid y el ERD se cruzó contra `01_schema.sql` (19/19 tablas, todos los valores de enum). **Queda incorporarlos al `.docx`**: la tabla final de `DIAGRAMAS.md` dice qué figura del informe sustituye cada uno.
- [ ] **Requisitos de rendimiento: dos de tres medidos.** ✅ «≤2 s bajo carga normal» (p95 = 1,19 s con 8 workers) y ✅ «reporte de 1000 estudiantes en <5 s» (3.790 → 1.068 ms tras corregir el N+1) quedaron medidos el 03/08/2026 (G11). 🟡 Sigue abierto **«200 concurrentes»**: está validado que el throughput escala ×6,6 de 1 a 8 workers y que satura sin errores 5xx, pero no la cifra exacta sobre el despliegue real con Octane. Ver §9.5.
- [x] ~~**`exam_attempts.institution_id` y `student_progress.institution_id` siguen sin FK**~~ → **Resuelto el 08/08/2026 (H8).** Se dejaron fuera de G10 por no desviarse del boceto del TFG; al fijar que manda el sistema, esa razón deja de valer. Ver `ANALISIS_MODELO_DATOS_TFG.md` §7.2.
- [ ] **Los borrados ahora son realmente destructivos.** Antes `DELETE /subjects|/groups|/exams|/users` fallaban con 500 cuando había contenido, lo que protegía por accidente. Ahora funcionan y cascadean: borrar una materia elimina sus exámenes **y todos los resultados de los alumnos**. El frontend debería pedir confirmación explícita. Ver `ANALISIS_MODELO_DATOS_TFG.md` §7.3.

### 📌 Pendientes abiertos (anotados 13/09/2026)

- [ ] 🟡 **Los temas dependen de que el profesorado los escriba.** `topic` es opcional y
  texto libre: un centro que no etiquete ítems no verá nada en `GET /reports/topics` ni
  en el diagnóstico por tema, y no habrá ningún error que lo avise. La agregación tolera
  mayúsculas y espacios, **no** sinónimos ni tildes. Si en el piloto (E4) se ve que los
  temas se dispersan, la salida es el catálogo de temas por materia que se descartó en D2.

- [ ] 🔴 **El worker de cola pasa a ser imprescindible.** Desde D1, sin `queue:work` los
  intentos se quedan en `preparing` y el alumno nunca ve el análisis. Ya figuraba en la
  checklist como **P1**, pero como un recurso más; ahora es requisito de funcionalidad.
  Verificar también que `QUEUE_CONNECTION` en Coolify **no** sea `sync` (**P2**).
- [ ] 🟡 **Los intentos entregados antes del 13/09 tienen `attempt_id` nulo** en sus
  recomendaciones y `ai_recommendations_status` nulo. Se comportan como «sin análisis
  encolado»: al abrir sus resultados se encolará uno. Es el comportamiento buscado, pero
  conviene saberlo antes de mirar datos viejos.

### 📌 Pendientes abiertos (anotados 10/09/2026)

- [x] ~~**Exportar los reportes también en XLSX**~~ → **Resuelto el 13/09/2026 (B1).** Rutas `results.xlsx` e `history.xlsx`, con el mismo dataset y los mismos permisos que sus versiones CSV. Ver [§2 Reportes](#-reportes).
- [x] ~~**Posible inyección de fórmulas en los CSV exportados**~~ → **Confirmado y corregido el 13/09/2026 (S4).** Se reprodujo con un `full_name` igual a `=HYPERLINK("http://…","clic")`: salía tal cual en el CSV. Ahora esas celdas se neutralizan en CSV y se escriben con tipo texto explícito en XLSX; lo cubre `tests/Feature/Crud/ReportExportsTest.php`.
- [x] ✅ **Decidido el 03/10/2026 (B1a): se quedan en UTC.** Los tres formatos siguen en UTC, como fija `config/app.php`; mostrar la hora del centro le toca al frontend con `institutions.settings.timezone`. Texto original: **Fechas de los reportes en UTC, no en la hora del centro.** CSV, XLSX y JSON usan UTC. `institutions.settings.timezone` existe pero ningún reporte lo lee. Decisión pendiente: convertir en todos los formatos o dejarlo documentado.

### 📌 Pendientes abiertos (anotados 08/08/2026)

> 📄 Contexto y evidencia en [§3.5](#35-las-relaciones-informe-vs-sistema-revisado-08082026) y [§3.6](#36-el-tutor-lo-que-hace-vs-lo-que-el-informe-dice).

- [x] ✅ **Resuelto el 13/09/2026 (D1)** — opción (a): el análisis IA se difiere a la cola (`defer_ai_recommendations_to_queue`). Texto original: 🔴 **Decidir qué dice el informe sobre las recomendaciones post-examen.** Hoy el submit las genera con plantillas, no con IA; el informe afirma lo contrario en cuatro pasajes ([122], [222], [255], [736]). Opciones: (a) diferir la generación IA a la cola, o (b) redactar el diseño real. **Es la decisión más expuesta del TFG** y condiciona la redacción del capítulo del tutor.
- [x] ✅ **Resuelto el 13/09/2026** — `questions.topic/indicator/difficulty` y `study_resources.subject_id` (`add_curricular_metadata`). Texto original: 🔴 **`questions` no tiene tema, indicador ni dificultad**, y `study_resources` no tiene `subject_id`. Sin esos metadatos no hay diagnóstico por tema, ni «temas más recomendados» para el docente ([173]), ni recurso por materia. Bloquea también el entregable «banco de 60 ítems con metadatos» de [171]. Decisión de alcance: añadir las columnas o recortar la promesa en [171], [222], [263] y [276].
- [x] ✅ **Resuelto (D4)** — la respuesta del tutor trae `ai_notice`. Texto original: 🟡 **El aviso de que la respuesta viene de una IA no está en el contrato.** [397] promete que el sistema lo informa «cada vez que el tutor intervenga»; la respuesta del chat es `{session_id, reply, message_count}`. O viaja en la respuesta, o queda como responsabilidad escrita del frontend.
- [x] ~~**`students.institution_id` y `group_students.institution_id` en NO ACTION**~~ → **Resuelto (H8).** Ver también §7.2 de `ANALISIS_MODELO_DATOS_TFG.md`.
- [x] ~~**Corregir las cifras del modelo de datos en `ANALISIS_MODELO_DATOS_TFG.md` §9.2**~~ → **Corregidas.** Eran **47 FK** y 19 tablas de dominio (15 entidades + 4 pivotes) al 08/08; **actualizadas el 03/10/2026 a 56 FK y 21 tablas de dominio (17 entidades + 4 pivotes)**. El estado final está en §1.1 de aquel documento.
- [x] ~~**Aplicar a producción las dos migraciones del 08/08 y regenerar `01_schema.sql`**~~ → **Hecho el 08/08/2026.** `migrate --force` + `schema:dump-sql` contra Supabase. Verificado en `pg_constraint`: 47 FK, las 5 tocadas correctas, y de las 18 columnas `institution_id` la única que no cascadea es `users` (`SET NULL`, deliberado). Datos idénticos antes y después (73 usuarios, 65 estudiantes, 206 materias, 3 intentos). **`ENABLE ROW LEVEL SECURITY` conservado en las 24 tablas** — era el riesgo de regenerar el artefacto. El dump solo reordenó dos bloques respecto a la edición a mano (pg_dump ordena por nombre de constraint); el contenido coincidía.
- [ ] 📄 **Llevar al `.docx` las contradicciones de `ANALISIS_MODELO_DATOS_TFG.md` §10.** Ocho internas (§10.1) y once contra el sistema (§10.2). ⚠️ **Los números de párrafo de la §9 están desfasados**: el `.docx` se editó después. Equivalencias en §10.3, y la recomendación es buscar por texto, no por índice.

### 📌 Pendientes abiertos (anotados 31/07/2026)

- [x] ~~**Cuello de botella de concurrencia: el submit de examen cuesta `20 + 3·N` queries**~~ → **Resuelto 31/07/2026 (G8).** `ExamGradingService::gradeAttempt` acumula las filas y hace dos INSERT por lotes: **22 queries constantes** (antes ~80 para 20 preguntas). Capacidad de entrega **de ~27/s a ~97/s**; el escenario de saturación desaparece del flujo de examen. `QueryBudgetTest` exige ahora coste plano. Nota: la mejora real fue ≈3,5×, no el ≈8× estimado, porque el coste fijo del endpoint (~20 queries) es ahora el que manda → nueva palanca en `ANALISIS_CONCURRENCIA.md` §5.5.
- [x] ✅ **Resuelto el 03/10/2026 (O3): 22 → 13 queries**, sin diferir nada a la cola. Desglose en `ANALISIS_CONCURRENCIA.md` §5.5 y tope en `QueryBudgetTest` (≤ 14). Texto original: **Coste fijo del submit: ~20 de las 22 queries son overhead**, no corrección (auth, tenant, validación, `recalcFromAttempts`, recomendaciones). Bajarlo a ~12 daría ~170 entregas/s. No urgente. Perfilarlo antes de tocar; buena parte podría ser `recalcFromAttempts`, diferible a la cola. Ver §5.5.
- [x] ~~**El tutor IA puede dejar sin workers al resto del sistema**~~ → **Resuelto 03/08/2026 (G9).** Limitador global `ai-global` por institución en las 3 rutas de OpenAI + contexto cacheado (7→3 queries/turno) + escritura incremental del JSONB (bytes constantes) + timeout acotado a 15 s. Ver `ANALISIS_CONCURRENCIA.md` §5.3.
- [x] ~~**Validar empíricamente el modelo de concurrencia**~~ → **Ejecutado 03/08/2026 (G11).** Prueba de carga con k6 contra base local desechable. Validado: coste por petición plano, throughput escala ×6,6 de 1 a 8 workers, saturación limpia sin errores 5xx, BD no es el cuello. Resultados en `ANALISIS_CONCURRENCIA.md` §6.
- [ ] **Medir el RTT real desde el contenedor desplegado.** Es lo único que no se puede medir desde desarrollo (desde el portátil son ~152 ms) y es el parámetro que domina todo el modelo. `psql "$DATABASE_URL" -c '\timing on' -c 'SELECT 1;'` desde producción. Ver `ANALISIS_CONCURRENCIA.md` §6.5.

- [x] ✅ **Resuelto el 03/10/2026 (O4): `php artisan schema:check-drift`.** Crea una base temporal en el mismo servidor, la migra desde cero, la vuelca con `schema:dump-sql` y la compara con el artefacto ignorando solo las dos cabeceras de versión de `pg_dump`; borra la base pase lo que pase. Sale con 1 si hay drift y muestra el diff. Se niega con la configuración cacheada y, salvo `--allow-remote`, con un host que no sea local (no corre contra Supabase por accidente). Uso local: `php artisan --env=testing schema:check-drift` (con `PG_DUMP_PATH` si `pg_dump` no está en el PATH). Primera ejecución: **sin drift**. Texto original: **Detección de drift esquema↔migraciones no automatizada.** El drift de `tokenable_id` (G3) vivió meses sin detectarse porque `SchemaIntegrityTest` corre sobre `01_schema.sql`, no contra las migraciones. El chequeo real hay que hacerlo a mano: BD limpia → `php artisan migrate` apuntando ahí → `php artisan schema:dump-sql --output=<tmp>` → `git diff --no-index` contra el artefacto. Si aparece algo más que la línea de versión de `pg_dump`, hay drift. **Pendiente:** empaquetarlo como comando `schema:check-drift` para poder correrlo en CI. *(Desde D8 el `ENABLE ROW LEVEL SECURITY` ya está en las migraciones, así que dejó de ser una excepción esperada en esta comparación.)*
- [x] ~~**`ENABLE ROW LEVEL SECURITY` fuera de las migraciones**~~ → **Resuelto el 13/09/2026 (D8).** La migración `2026_09_13_000004` lo declara sobre **26 tablas** (las 20 de dominio, incluida la nueva `ai_tutor_incidents`, más las 5 del framework y `institutions`). Es idempotente, así que en Supabase —donde ya estaba— no cambió nada; verificado tras aplicarla: la app sigue leyendo con normalidad. **Efecto colateral que quita una trampa:** `schema:dump-sql` ya recoge el RLS desde la propia base, así que dejó de haber que repegar el bloque a mano tras cada regeneración.
  - ⚠️ **Corrección del 15/09/2026:** «la app sigue leyendo con normalidad» no era la buena noticia que parecía. Seguía leyendo porque **el RLS no la afecta** (rol con `rolbypassrls`) y porque **no hay ni una sola política** (`pg_policies` = 0 sobre las 26 tablas). Lo que este RLS hace es denegar todo **a los demás roles**; el aislamiento entre instituciones no lo da la base. Ver §5.1.

---

> **Backend prácticamente completo** — módulos, bugs, seguridad, optimizaciones, brechas TFG, tests de integración y comportamiento de eliminación implementados. Quedan los pendientes abiertos de arriba (no bloqueantes).
> Fuera del código: frontend (**React 19 + Vite + TypeScript**, sin Next.js), banco de ítems (60+ preguntas), piloto con usuarios, documento académico.
>
> Lo que **sí** puede bloquear la defensa no es técnico: lo que el informe dice que hace
> el tutor ([§3.6](#36-el-tutor-lo-que-hace-vs-lo-que-el-informe-dice)) y las
> contradicciones del documento consigo mismo, recogidas por escrito en
> `ANALISIS_MODELO_DATOS_TFG.md` §10 para que el equipo entre a corregirlas.


### 5.1 Qué aísla de verdad una institución de otra (15/09/2026)

**No el RLS.** Comprobado contra la base real, no deducido:

| Comprobación | Resultado |
|---|---|
| Rol de la aplicación | `postgres`, con **`rolbypassrls = true`** |
| Políticas en las 26 tablas con RLS | **0** (`select count(*) from pg_policies` → 0) |
| Roles sin bypass | `anon`, `authenticated`, `authenticator` |

RLS activo **sin políticas** significa, en PostgreSQL, *denegar todo*. Así que el efecto real
del RLS de D8 es: para la aplicación, nada; para cualquier otro rol, acceso cero.

Eso **no es inútil** —la amenaza realista en Supabase es que alguien use la clave `anon`
contra PostgREST, y por esa vía hoy no sale una fila— pero hay que decirlo con precisión:
**ninguna política compara `institution_id` con nada**. El RLS no es, ni ha sido nunca, el
aislamiento entre centros. ⚠️ **El informe no puede presentarlo como lo que protege los datos
de los menores.** Lo que los protege es `TenantScoped` más los controladores, revisados en S1
y ahora cubiertos por `tests/Feature/Security/AislamientoMultitenantTest.php`.

**El reparto real:**

- **15 modelos** llevan `TenantScoped`. Los **3 que no** —`User`, `Institution` y
  `AiTutorIncident`— es deliberado y está documentado en cada uno: el superadministrador es
  externo a las instituciones y necesita leer a través de ellas. Ahí el filtro lo pone el
  controlador, y **ahí es donde aparecen los agujeros**: el único hallazgo real de S1 fue en
  `/users`, uno de esos tres.
- En HTTP el trait **falla cerrado**: sin tenant lanza, en vez de devolver las filas de todas
  las instituciones.

**La mina que se desactivó.** Esa decisión la tomaba `app()->runningInConsole()`, que mira
`PHP_SAPI`. Pero **Octane arranca desde consola**: con `--server=swoole` o `--server=roadrunner`
el SAPI *es* `cli` en plena petición HTTP, y el trait habría dejado de lanzar para empezar a
devolver datos de todas las instituciones **sin un solo error**. Con FrankenPHP —lo que fija
el `Dockerfile`— no ocurre, pero era una palabra del `CMD` de distancia, y el `CMD` se toca
justo al desplegar (P1). Ahora la marca la pone el middleware global `MarcaContextoHttp`: el
entorno se declara, no se adivina.

**Escrituras crudas.** Una docena de consultas sobre `group_students`, `groups` y
`student_subjects` en `GroupController`, `StudentController`, `BulkReassignmentService` y
`Exam::scopeVisibleTo()` no llevaban `institution_id`: colgaban de un objeto ya acotado, así
que eran correctas *por deducción*. Ahora lo dicen ellas mismas. Con datos coherentes no
cambia nada; con una fila incoherente —una carga mal hecha, un arreglo a mano— la diferencia
es entre tocar otro centro y no tocarlo. Los tests siembran esa incoherencia a propósito.

**El worker de cola** no tiene tenant: `GenerateAiRecommendations` lo fija desde el intento y
lo suelta en un `finally`, pensando en que el worker es de vida larga. Es el patrón que debe
copiar cualquier job nuevo de P1.

#### Viabilidad de un RLS que sí aísle (investigado, no implementado)

Lo que **está comprobado que se puede**:

- `postgres` tiene `rolcreaterole`, así que se puede crear un rol de aplicación sin
  `BYPASSRLS`. Las 26 tablas son suyas, de modo que habría que otorgar permisos explícitos.
- Las variables de sesión funcionan a través del pooler: `set app.institution_id = '…'` y
  `current_setting('app.institution_id', true)` devuelven lo esperado. Es el mecanismo sobre
  el que se escribirían las políticas.

Lo que **queda por verificar**: si Supavisor acepta un rol propio como usuario del pooler
(el formato es `rol.<project-ref>`). Es una prueba empírica que exige crear el rol.

**El coste no está en la base, está en la aplicación.** La conexión se reutiliza entre
peticiones de distintos centros, así que la variable habría que fijarla **en cada petición**
(un roundtrip más) y limpiarla sin fallo: un valor olvidado del anterior acotaría la siguiente
al centro equivocado. Es la misma clase de trampa que el `tenant_id` del contenedor bajo
Octane, con la diferencia de que esta falla en silencio. Además, el superadministrador no
tiene institución, así que las políticas necesitarían un modo «sin centro», y las migraciones
y el worker, o la variable, o una conexión aparte.

---

## 6. Referencia de endpoints existentes

### Públicos (sin auth)
| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/ping` | Health check |
| POST | `/api/auth/login` | Login |
| POST | `/api/password/forgot` | Solicitar reset |
| POST | `/api/password/verify` | Verificar token de reset |
| POST | `/api/password/reset` | Resetear contraseña |

### Autenticados — cualquier rol
| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/auth/me` | Usuario autenticado |
| POST | `/api/auth/logout` | Revocar el token actual |
| POST | `/api/password/change` | Cambiar la propia contraseña |
| GET | `/api/notifications` | Mis notificaciones en la app (`?unread=1`; `meta.unread_count`) — cualquier rol |
| PATCH | `/api/notifications/{id}/read` | Marcar una como leída (ajena o inexistente → 404) |
| POST | `/api/notifications/read-all` | Marcar todas como leídas (`data.marked`) |

> La documentación **no se sirve por HTTP** (decisión del usuario, 10/10/2026): no hay
> Swagger UI, `/docs` ni `public/docs/`. El OpenAPI se genera con
> `php artisan openapi:generate` en `storage/api-docs/` y se lee como fichero.
> L5-Swagger está en `dont-discover`; lo vigila `DocumentacionNoExpuestaTest`.
> **Cómo verlo** (visor incluido en `docs/openapi/`, regenerarlo, importarlo, probar endpoints): [`OPENAPI.md`](OPENAPI.md).

### Autenticados — Solo estudiante
| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/students/me` | Mi perfil |
| GET | `/api/students/me/available-exams` | Exámenes disponibles para mí |
| POST | `/api/exams/{exam}/attempts/start` | Iniciar intento |
| POST | `/api/exams/{exam}/attempts/{attempt}/submit` | Enviar intento |
| PATCH | `/api/exams/{exam}/attempts/{attempt}/pause` | Pausar intento |
| PATCH | `/api/exams/{exam}/attempts/{attempt}/resume` | Reanudar intento |
| GET | `/api/exams/{exam}/attempts/{attempt}` | Ver intento |
| GET | `/api/exam-attempts/{attempt}/recommendations` | Recomendaciones del intento; la 1.ª consulta encola el análisis IA |
| POST | `/api/exam-attempts/{attempt}/recommendations/regenerate` | Regenerar recomendaciones IA |
| GET | `/api/student-progress/me` | Mi progreso por materia |
| GET | `/api/ai-recommendations/me` | Mis recomendaciones IA |
| POST | `/api/ai/tutor/chat` | Chat con tutor IA — contexto opcional `subject_id` y `exam_id` |
| GET | `/api/ai/tutor/sessions` | Mis sesiones del tutor |
| GET | `/api/ai/tutor/sessions/{id}` | Una sesión con sus mensajes y `awaiting_reply` (recoge el modo `async`) |
| PATCH | `/api/ai/tutor/sessions/{id}/end` | Finalizar sesión del tutor |

### Autenticados — Admin, Profesor y Estudiante (lectura compartida)
| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/exams` | Lista exámenes |
| GET | `/api/exams/{exam}` | Ver examen |
| GET | `/api/exams/{exam}/questions` | Ver preguntas |
| GET | `/api/subjects` | Lista materias — filtros `search` (parcial, ignora mayúsculas) y `per_page` (1..100); incluye `exams_count` |
| GET | `/api/subjects/{subject}` | Ver materia |
| GET | `/api/study-resources` | Lista recursos |
| GET | `/api/study-resources/{id}` | Ver recurso |
| GET | `/api/calendar-events` | Lista eventos |
| GET | `/api/calendar-events/{id}` | Ver evento |

### Autenticados — Admin y Profesor
| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/users` | Lista usuarios (admin+teacher, scoped por institución) |
| GET | `/api/users/{id}` | Ver usuario (admin+teacher) |
| POST | `/api/register` | **Alta de usuario (solo admin)** — en la institución del admin |
| GET | `/api/students/bulk-upload/template` | Plantilla CSV de carga masiva (**solo admin**) |
| POST | `/api/students/bulk-upload` | Carga masiva CSV/XLSX (**solo admin**) — crea cuentas + envía correo de contraseña |
| PUT/PATCH | `/api/users/{id}` | Editar usuario (**solo admin**) |
| PATCH | `/api/users/{id}/status` | Cambiar estado usuario (**solo admin**) |
| PATCH | `/api/users/{id}/reset-password` | Resetear contraseña (**solo admin**) |
| DELETE | `/api/users/{id}` | Eliminar usuario (**solo admin**) — cascada a student, intentos, etc. |
| GET | `/api/students` | Lista estudiantes |
| GET/PUT | `/api/students/{id}` | Ver/editar estudiante |
| PATCH | `/api/students/{id}/status` | Cambiar estado estudiante |
| GET/POST/PUT/DELETE | `/api/groups` | CRUD grupos (`apiResource`) |
| POST | `/api/groups/{group}/students` | Alta de estudiantes en el grupo (body: `student_user_ids[]`). Idempotente; reabre membresías cerradas |
| DELETE | `/api/groups/{group}/students` | Baja **lógica** del grupo (body: `student_user_ids[]`) — marca `left_at`, conserva historial |
| POST/PUT/DELETE | `/api/exams` | Mutaciones de exámenes. Los `group_ids` exigen asignación **en la materia** del examen (403) |
| PATCH | `/api/exams/{exam}/status` | Transiciones `draft→published→active→completed`. Revalida la asignación al publicar/activar |
| POST/PUT/DELETE | `/api/exams/{exam}/questions` | Mutaciones de preguntas |
| PUT/DELETE | `/api/questions/{question}` | Update/delete pregunta |
| GET | `/api/exam-attempts/{attempt}/answers` | Ver respuestas de intento |
| PATCH | `/api/student-answers/{answer}/review` | Revisar respuesta SA/Essay |
| GET | `/api/student-progress` | Lista progreso de estudiantes |
| POST | `/api/student-progress` | Upsert manual de progreso |
| POST | `/api/student-progress/recalc` | Recalcular progreso desde intentos |
| POST/PUT/DELETE | `/api/study-resources` | Mutaciones de recursos |
| POST/PUT/DELETE | `/api/calendar-events` | Mutaciones de eventos |
| POST | `/api/ai/generate` | Generar texto con IA (prompt libre) |
| GET | `/api/ai-recommendations` | Lista recomendaciones |
| GET | `/api/ai-recommendations/{id}` | Ver recomendación |
| GET | `/api/reports/exams/{exam}/results` | Reporte de examen |
| GET | `/api/reports/exams/{exam}/results.csv` | Reporte del examen en CSV (secciones como el PDF) |
| GET | `/api/reports/exams/{exam}/results.xlsx` | Reporte del examen en XLSX (mismas secciones y permisos que el CSV) |
| GET | `/api/reports/exams/{exam}/summary` | Agregados del examen para gráficos |
| GET | `/api/reports/students/{id}/history` | Historial estudiante |
| GET | `/api/reports/students/{id}/history.csv` | Reporte del estudiante en CSV (secciones como el PDF) |
| GET | `/api/reports/students/{id}/history.xlsx` | Reporte del estudiante en XLSX (mismas secciones y permisos que el CSV) |
| GET | `/api/reports/students/{id}/summary` | Agregados del estudiante para gráficos |
| GET | `/api/reports/topics` | Temas a reforzar, agregados y sin nombres (docente: sus grupos; admin: la institución) |
| GET | `/api/platform/ai-tutor-metrics` | Métricas del tutor IA — **solo superadmin**, solo agregados (D5) |
| GET | `/api/reports/students/{id}/strategies` | Estrategias del tutor (acotado a exámenes propios) |
| GET | `/api/reports/ai/tutor-usage` | Métricas de uso del tutor — el top nominal de alumnos **solo lo ve el admin** |
| GET | `/api/system/config` | Configuración de la institución |
| GET | `/api/analytics/institution` | Estadísticas institucionales |
| GET | `/api/analytics/subjects` | Rendimiento por materia |
| GET | `/api/analytics/students/{id}` | Detalle analítico de estudiante |

### Autenticados — Solo Estudiante (adicionales)
| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/students/me/subjects` | Mis materias inscritas |
| GET | `/api/ai/tutor/diagnosis` | Diagnóstico IA de mi progreso |
| GET | `/api/reports/students/me/strategies` | Mis estrategias del tutor (sin el chat) |

### Autenticados — Admin y Profesor (materias del estudiante)
| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/students/{id}/subjects` | Materias inscritas de un estudiante |
| POST | `/api/students/{id}/subjects` | Inscribir estudiante a materia |
| DELETE | `/api/students/{id}/subjects/{subject}` | Desinscribir estudiante de materia |

### Autenticados — Solo SUPERADMIN (operador de plataforma, externo a los centros)
| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/api/institutions` | Lista instituciones (filtros: `q`, `is_active`) |
| POST | `/api/institutions` | Alta de institución |
| GET | `/api/institutions/{id}` | Ver institución + recuento de cuentas por rol |
| PUT | `/api/institutions/{id}` | Editar institución |
| PATCH | `/api/institutions/{id}/toggle` | Activar/desactivar institución |
| DELETE | `/api/institutions/{id}` | ⚠️ **Irreversible**: cascada a las 19 tablas del centro + borra sus cuentas |
| POST | `/api/institutions/{institution}/admins` | Crear administrador del centro (nace inactivo, recibe enlace) |
| GET | `/api/institution-admins` | Lista administradores (filtros: `institution_id`, `status`, `q`) |
| GET/PUT | `/api/institution-admins/{id}` | Ver/editar administrador (404 si no es `user_type=admin`) |
| PATCH | `/api/institution-admins/{id}/status` | Activar/suspender administrador |
| PATCH | `/api/institution-admins/{id}/reset-password` | Enviar enlace de contraseña |
| DELETE | `/api/institution-admins/{id}` | Eliminar (409 si es el único del centro) |

> El superadmin **no tiene ninguna otra ruta**, y tampoco podría usarla: sin `institution_id` nunca hay `tenant_id` y `TenantScoped` rechaza la consulta. Se crea solo por consola (`php artisan superadmin:create`).

### Añadidos entre el 10/10 y el 22/10/2026
| Rol | Método | Ruta | Descripción |
|-----|--------|------|-------------|
| Estudiante | PUT | `/api/exams/{exam}/attempts/{attempt}/draft` | Autoguarda el borrador completo (`answers`, hasta 300). Sustituye el anterior; 409 si el intento ya se envió o venció |
| Estudiante | GET | `/api/exams/{exam}/attempts/{attempt}/draft` | Recupera el borrador (recarga de la pestaña) |
| Estudiante | GET | `/api/ai/tutor/quota` | Consultas que le quedan hoy al tutor (tope diario por estudiante) |
| Admin y Profesor | GET | `/api/ai/staff/quota` | Usos de IA que le quedan hoy al personal (tope compartido) |
| Admin y Profesor | POST | `/api/ai/teacher/chat` | Asistente del docente: conversa sobre los resultados de su clase |
| Admin y Profesor | POST | `/api/ai/plan` | Plan completo (las cuatro secciones) de un estudiante para un examen |
| Admin | GET | `/api/users/directory` | Todo lo de «Usuarios y roles» en una sola petición |
| Admin y Profesor | GET | `/api/reports/exams/pending-reviews` | Respuestas cortas sin calificar, contadas por examen (el docente, solo los suyos) |
| Admin y Profesor | GET | `/api/reports/exams/{exam}/pending-reviews` | Todas las respuestas cortas de un examen, pendientes primero, con el nº de intento |
| Admin y Profesor | GET | `/api/reports/exams/{exam}/analysis` | Análisis del grupo en un examen; la lectura en palabras es la guardada (`stale` si hubo entregas o revisiones nuevas) o, si no hay, la calculada con reglas. No llama a OpenAI |
| Admin y Profesor | POST | `/api/reports/exams/{exam}/analysis/ai` | «Redactar con IA» esa lectura, con datos agregados y sin nombres. Tope `OPENAI_ANALYSIS_AI_PER_EXAM` por examen; si el modelo falla devuelve la calculada (`narrative.source`) |
| Admin y Profesor | GET | `/api/reports/students/{id}/failed-questions` | Preguntas y temas que más falló el estudiante (`?limit=` 1–30; el docente, acotado a sus materias) |
| Público | GET | `/up` | Salud: texto `OK`, sin base de datos (fuera de `/api`) |

Cambios de contrato en rutas que ya existían:

| Ruta | Antes | Ahora |
|------|-------|-------|
| `PATCH /api/student-answers/{id}/review` | `points_awarded` obligatorio | Opcional: lo decide el servidor (todos los puntos o 0); si se manda y no coincide → 422 |
| `PATCH /api/institution-admins/{id}/reset-password` | Solo enviaba el enlace | Con `password` (+ `password_confirmation`) asigna una clave temporal, obliga a cambiarla y cierra sus sesiones; no activa la cuenta |
| `DELETE /api/teacher-assignments/{id}` y `/bulk` | Siempre retiraba | 409 con `data.retenidas` si el docente tiene exámenes de esa materia en ese grupo; el lote es todo o nada |
| `POST/PATCH /api/study-resources` | `url` solo de dominios educativos | Cualquier `http(s)`; la lista de dominios aplica a lo que genera la IA |
| `GET /api/subjects` | `exams_count` del centro | Para un docente, solo los exámenes que creó |
| `GET /api/students/me/attempts` | Tres consultas | Una (examen unido; materia del catálogo cacheado) |

### Autenticados — Solo Admin de institución
| Método | Ruta | Descripción |
|--------|------|-------------|
| POST | `/api/subjects` | Crear materia — nombre único por institución (ignora mayúsculas/espacios) |
| PUT/PATCH | `/api/subjects/{subject}` | Renombrar materia — misma regla de unicidad |
| DELETE | `/api/subjects/{subject}` | Eliminar materia — **cascadea** a exámenes → preguntas → intentos → respuestas |
| GET | `/api/teacher-assignments` | Lista asignaciones docente→grupo→materia (filtros: `teacher_user_id`, `group_id`, `subject_id`) |
| POST | `/api/teacher-assignments` | Asignar docente: crea el producto **grupo × materia**; idempotente |
| DELETE | `/api/teacher-assignments/bulk` | Retirar todas las de un docente (opcionalmente en un grupo) |
| DELETE | `/api/teacher-assignments/{id}` | Retirar una asignación |
| POST | `/api/groups/{group}/students` | Matricular estudiantes — **admin-only** desde el 08/08/2026 |
| DELETE | `/api/groups/{group}/students` | Baja lógica (`left_at`) — **admin-only** |
| POST | `/api/students/bulk-upload` | Carga masiva — exige columna **`aula`** (`throttle:bulk-upload`) |
| POST | `/api/bulk/reassign-group` | Reasignación masiva de grupo (`throttle:bulk-ops`) |
| POST | `/api/bulk/reassign-subjects` | Reasignación masiva de materias (`throttle:bulk-ops`) |
| POST | `/api/bulk/reset-progress` | Reseteo de progreso para repitentes (`throttle:bulk-ops`) |
| PUT | `/api/system/config` | Editar configuración de **su** institución (incl. `passing_percentage`) |

> El admin de institución **no tiene acceso a `/api/institutions`** (403 en todas sus rutas, incluida la de su propio centro). Su institución la configura por `GET`/`PUT /api/system/config`.

#### Reasignación masiva — contrato

Ambos endpoints aceptan el lote por **`student_user_ids`** (lista de uuid) **o** por **`from_group_id`** (todos los activos de ese grupo). Son mutuamente excluyentes: mandar los dos da 422.

`POST /api/bulk/reassign-group`

```jsonc
{
  "student_user_ids": ["uuid", "..."],   // o "from_group_id": "uuid"
  "exclude_student_user_ids": ["uuid"],  // opcional, SOLO con from_group_id (422 con lista)
  "to_group_id": "uuid",                 // requerido
  "sync_student_fields": true            // opcional (default true)
}
```

- `exclude_student_user_ids` (03/10/2026, O5) quita ids del grupo origen antes de mover; los excluidos conservan su membresía. La respuesta trae `excluded` con los que **de verdad** se quitaron (un id que no estaba en el grupo no cuenta). Si se excluye a todos: 422 con `excluded`.
- Cierra con `left_at` las membresías activas en otros grupos (conserva historial).
- Da de alta en el destino; si el estudiante ya estuvo ahí y se fue, reabre la fila con `joined_at` nuevo.
- Los que **ya están activos** en el destino no se tocan (salen como `already_in_group`, no como `moved`).
- Recalcula `student_count` de los grupos de origen **y** del destino.
- Con `sync_student_fields` sincroniza `students.grade`, `section` y `group_code` con el grupo destino.

`POST /api/bulk/reassign-subjects`

```jsonc
{
  "from_group_id": "uuid",               // o "student_user_ids": ["uuid", ...]
  "subject_ids": ["uuid", "..."],
  "mode": "replace"                      // replace | add | remove
}
```

| `mode` | Efecto |
|--------|--------|
| `replace` | El estudiante queda **exactamente** con las materias indicadas. Con lista vacía queda sin materias (es válido y deliberado) |
| `add` | Añade las indicadas sin quitar nada. Idempotente: repetir la llamada no duplica ni pisa el `enrolled_at` original |
| `remove` | Desinscribe solo las indicadas |

`add` y `remove` exigen al menos una materia (422 si va vacío); solo `replace` admite lista vacía.

`POST /api/bulk/reset-progress` — **reseteo de progreso (repitentes)**

```jsonc
{
  "from_group_id": "uuid",               // o "student_user_ids": ["uuid", ...]
  "subject_ids": ["uuid", "..."]         // opcional; vacío = todas sus materias
}
```

Pone `mastery_percentage` a 0 **y marca `student_progress.reset_at`**. Esa marca es lo que hace el reseteo duradero: `StudentProgressService::recalcFromAttempts` ignora los intentos anteriores al corte, así que el próximo examen enviado (o la próxima revisión de respuesta) no restaura la nota del año pasado. Sin ella, el reseteo sería puramente cosmético.

- **Los intentos y respuestas NO se borran**: el historial académico se conserva íntegro, solo deja de contar para el dominio actual.
- `students.overall_average` se recomputa en el acto (deriva del progreso).
- **No** se toca `exams_completed_count` (es un total histórico: el estudiante sí rindió esos exámenes) ni `last_activity_at` (esto es una acción del admin, no actividad del estudiante).
- Los intentos **posteriores** al corte vuelven a contar con normalidad.

**Respuesta** (los tres): resumen con `requested`, `skipped` y los contadores de la operación. Los ids que no correspondan a un estudiante de la institución **no abortan el lote**: vuelven en `skipped`. Lo que sí corta es un grupo o materia de otra institución (404 / 422). Todo corre en una transacción: se aplica el lote entero o nada.

#### Receta: promoción de fin de año (con repitentes y alumnos nuevos)

Punto de partida: **quedarse en el mismo grado no es quedarse en el mismo grupo**. Los grupos llevan `year`, así que "7-A 2026" y "7-A 2027" son filas distintas. Un repitente **también se reasigna**: de 7A‑2026 a 7A‑2027. Si no se le mueve, su membresía sigue apuntando al grupo del año pasado y contamina el `student_count` de un grupo que ya no existe operativamente.

El orden importa, y aprovechándolo no hace falta ningún parámetro de exclusión:

1. **Crear los grupos del año nuevo** (7A‑2027, 8A‑2027, …).
2. **Mover primero a los repitentes**, por lista explícita, al grupo de su mismo grado del año nuevo:
   ```jsonc
   { "student_user_ids": ["<repitentes>"], "to_group_id": "<7A-2027>" }
   ```
3. **Mover al resto con `from_group_id`**. Como el paso 2 ya cerró la membresía de los repitentes en 7A‑2026, `from_group_id` **solo devuelve a los que quedan**, es decir los promovidos:
   ```jsonc
   { "from_group_id": "<7A-2026>", "to_group_id": "<8A-2027>" }
   ```
4. **Alumnos nuevos de matrícula:** primero existir (`POST /api/register` o `POST /api/students/bulk-upload`, ambos admin-only), después asignarlos con `POST /api/groups/{group}/students` o con `reassign-group` por lista.
5. **Plan de materias por grupo**, con `mode: "replace"`:
   ```jsonc
   { "from_group_id": "<7A-2027>", "subject_ids": ["<plan de 7º>"], "mode": "replace" }
   ```

Notas del paso 5 y sus efectos sobre repitentes:

- `replace` **no reinicia** las inscripciones que ya existían: borra solo lo que sobra y las altas usan `insertOrIgnore`, así que una materia que el repitente ya cursaba conserva su `enrolled_at` original.
- `reassign-subjects` **no toca el progreso**. Para que el repitente arranque de cero está el paso 6.

6. **Resetear el progreso de los repitentes** (solo ellos, no los promovidos):
   ```jsonc
   { "student_user_ids": ["<repitentes>"] }   // o "from_group_id": "<7A-2027>"
   ```
   `POST /api/bulk/reset-progress`. Sin `subject_ids` resetea todas sus materias; con `subject_ids` solo las indicadas (útil si arrastra únicamente algunas).

> **Alternativa sin depender del orden (03/10/2026, O5):** `exclude_student_user_ids` en `reassign-group` permite hacer el paso 3 de una vez, excluyendo a los repitentes, y moverlos después con el paso 2:
> ```jsonc
> { "from_group_id": "<7A-2026>", "exclude_student_user_ids": ["<repitentes>"], "to_group_id": "<8A-2027>" }
> ```

---

*Sección de reasignación masiva, redactada el 31/07/2026. La fecha del documento
completo está en la cabecera.*

---

## 7. Límites de peticiones (07/08/2026)

Definidos en `config/rate_limits.php`, ajustables por entorno. Los limitadores con
nombre se registran en `AppServiceProvider::registrarLimitadores()`.

> **Actualizado el 08/08/2026.** Hasta esa fecha solo cuatro de estos límites eran
> configurables; los otros ocho estaban escritos a mano en `routes/api.php` como
> `throttle:5,1`. Ahora los doce son limitadores con nombre que leen de config.
>
> **Un cambio de comportamiento que conviene conocer:** `throttle:N,1` daba a cada
> ruta su propio contador, mientras que un limitador con nombre comparte cubo
> entre las rutas que lo usan. `password` cubre ahora `forgot`, `reset` y `change`
> con un solo cupo de 5/min, y `bulk-ops` cubre las tres reasignaciones masivas
> con 10/min. Es lo deseable —quien ataca la recuperación de contraseña no debería
> sumar 5+5+5— y en la práctica no colisiona, porque las rutas públicas cuentan
> por IP y las autenticadas por usuario.

| Ámbito | Límite | Clave |
|---|---|---|
| **Toda la API** (grupo `api`) | 120/min | usuario autenticado, o IP si no lo hay |
| **`POST /auth/login`** | 5/min **y** 60/min | correo+IP **y** IP |
| Contraseñas (`forgot`, `reset`, `change`) | 5/min | IP |
| `password/verify` | 10/min | IP |
| Tutor IA (chat) | 30/min + **`ai-global` 120/min** | usuario + **institución** |
| `ai/generate` | 20/min | usuario |
| Carga masiva | 3/min | usuario |
| Operaciones en lote | 10/min | usuario |

**El login no tenía ningún tope hasta el 07/08/2026.** Con `BCRYPT_ROUNDS=10` cada
intento cuesta ~100 ms de CPU, así que servía para fuerza bruta *y* para agotar los
workers. La clave compuesta **correo+IP** es deliberada: solo por correo, un tercero
podría dejar fuera a un alumno agotándole el cupo antes de un examen; solo por IP,
se bloquearía a un aula entera tras el mismo NAT — que es el pico real del sistema.
Cubierto por `tests/Feature/Auth/LoginThrottleTest.php`, incluido un caso de 30
alumnos entrando desde la misma IP.

⚠️ **Y todo depende de `TRUSTED_PROXIES`.** En producción la app va detrás de
Traefik: sin declarar proxies de confianza, `$request->ip()` devuelve la IP del
proxy y **todos los límites por IP agrupan a los usuarios en un único cubo** — el
tope de 60/min pensado para un aula tras un NAT se aplicaría a todo el sistema a
la vez, y se autobloquearía sin que nadie lo atacara. Configurado en
`config/trusted_proxies.php` (rangos privados por defecto, que no son
falsificables desde internet). Cubierto por `tests/Feature/Auth/TrustedProxiesTest.php`.

**Defensa en profundidad, más allá de los límites:**

| Medida | Dónde |
|---|---|
| `statement_timeout` 15 s en peticiones HTTP | `config/database.php` + `AppServiceProvider`; **no** en consola, para no cortar migraciones |
| Reciclado de workers cada 500 peticiones | `Dockerfile` (`octane:start --max-requests=500`) |
| Tamaño máximo de subida | 5 MB / 5.000 filas en carga masiva |

**Lo que NO cubre la aplicación:** un DDoS volumétrico no se para desde Laravel.
Hace falta una capa de red delante (Cloudflare), hoy **no desplegada** — ver
`docs/DEPLOY_COOLIFY.md` §9. Conviene decirlo así en el informe: el requisito no
funcional de disponibilidad del 99 % no se sostiene solo con la aplicación.

⚠️ **Todo esto depende de `CACHE_STORE`.** Los contadores viven en la caché: con
`array` y Octane cada worker lleva el suyo y ningún límite es global — con ~40
workers, un 5/min se convierte en 200/min. Debe ser `database`, `file` o `redis`.
`AppServiceProvider` escribe un `Log::warning` al arrancar si detecta `array` fuera
de tests.

---

## 8. Ciclo de vida de la cuenta (07/08/2026)

**Una cuenta creada por carga masiva nace `inactive` y la activa su dueño** al
definir la contraseña desde el enlace del correo. Es el único punto donde una
cuenta pasa a `active` por acción del usuario.

| Vía de alta | `status` inicial | Motivo |
|---|---|---|
| Carga masiva CSV/XLSX | **`inactive`** | La contraseña es aleatoria: nadie puede entrar hasta que su dueño la defina |
| `POST /api/register` (admin) | `active` | El admin escribe la contraseña y la entrega en mano; **no se envía correo**, así que crearla inactiva la dejaría inservible |

Flujo completo del alta:

```
Admin sube CSV → User(status=inactive, contraseña aleatoria) + Student
   ↓ PasswordSetupService: token hasheado en password_reset_tokens
   ↓ PasswordSetupMail encolado → lo envía el worker
Usuario pulsa el enlace → GET /password/reset/{token}?email=…  (formulario Blade)
   ↓ POST /api/password/reset
   ↓ guarda password_hash · status pasa a active · consume el token · revoca sesiones
Ya puede entrar → POST /api/auth/login  (exige status === active)
```

Reglas que sostienen el flujo:

- **`/password/forgot` responde a cuentas `active` e `inactive`, nunca a `suspended`.** Sin esto, quien perdiera el correo de alta quedaba bloqueado para siempre. Una cuenta suspendida la bloqueó un administrador a propósito y no debe tener vía de vuelta.
- **La petición no hace nada que dependa de la cuenta (O6, 03/10/2026).** Solo valida y encola `EnviarEnlaceRecuperacion($email)`; buscar al usuario, crear el token y enviar el correo ocurre en el worker. Antes, aun con el bcrypt igualado, quedaban ~13 ms de diferencia (INSERT del token + encolado del correo) con los que se podía saber qué correos están registrados. Lo vigila un test que exige **las mismas consultas** para un correo registrado y uno inexistente. Consecuencia: sin `queue:work` no llega el enlace.
- **El correo se elige según el estado:** `inactive` recibe `PasswordSetupMail` («activá tu cuenta»); el resto, `PasswordResetMail`. A quien nunca tuvo contraseña no se le habla de recuperarla.
- **Solo se activa desde `inactive`.** Un reset sobre una cuenta `suspended` cambia la contraseña pero **no la reactiva**.
- La columna `users.status` pasó a `DEFAULT 'inactive'` (migración `2026_08_07_000001`) para que la base no contradiga la regla. **No modifica filas existentes.**

**Decidido el 13/09/2026 (D6): `PATCH /users/{id}/reset-password` sigue sin activar
la cuenta, pero ahora la respuesta lo dice.** La regla no se toca —activar exige que
el titular defina contraseña desde el enlace, porque eso prueba que controla el
buzón, y eso un administrador no puede acreditarlo en su nombre—; lo que se corrige
es la trampa de soporte. La respuesta devuelve:

```json
{
  "message": "Contraseña actualizada y tokens revocados, pero la cuenta sigue sin activarse: …",
  "data": { "status": "inactive", "can_sign_in": false, "activation_needed": true }
}
```

Con eso el administrador sabe, en el momento, que tiene que enviarle el enlace de
activación en vez de entregar una contraseña que no sirve. Si hace falta forzarlo de
todos modos, sigue estando `PATCH /users/{id}/status`.

---

## 9. Entregables del TFG fuera del código

> Rescatado de `ANALISIS_BRECHAS_TFG.md` (17/04–09/05/2026) al eliminarlo el 05/08/2026: el
> resto de aquel documento había quedado obsoleto —hablaba de 142 tests, de «JWT» y de que el
> proyecto «carece completamente de frontend»— y su función de comparar sistema contra informe
> la cubre hoy `ANALISIS_MODELO_DATOS_TFG.md` §9. Esto es lo único que no estaba recogido en
> ningún otro sitio. **Cada punto se reverificó contra el código el 05/08/2026**; los que ya
> estaban resueltos (validación MIME del bulk-upload, política de contraseñas en `resetPassword`,
> RBAC, whitelist de recursos IA, headers de seguridad, N+1, índices) no se han traído.

### 9.1 Entregables no-código exigidos por el TFG

| Entregable | Prioridad | Nota |
|---|---|---|
| Mockups / prototipo visual (Figma) — Sprint 1 | ALTA | Sin prototipo entregado |
| **Banco de ítems**: mínimo 60 preguntas reales con metadatos (tema, indicador, dificultad) | ALTA | Los seeders traen muy pocas. **Desbloqueado el 13/09/2026 (D2)**: `questions` ya tiene `topic`, `indicator` y `difficulty` donde guardarlos |
| Acta del taller de co-diseño con docentes | ALTA | Entregable de Fase 1 |
| Piloto con usuarios reales (docentes y estudiantes) | ALTA | Fase de validación; condiciona los cap. 7 y 8 del informe |
| Rúbricas para preguntas abiertas | MEDIA | Fase 2 |
| Mini-guía para creación de nuevos ítems | MEDIA | Fase 2 |
| Manual de usuario básico en línea | MEDIA | Requisito no funcional de usabilidad |
| Cronograma / bitácora del proyecto | MEDIA | Capítulo 11 del informe |
| Anexo 1: encuestas a docentes y estudiantes | — | Diseñar y aplicar |
| Anexo 2: guía de entrevistas semi-estructuradas | — | Diseñar y aplicar |

### 9.2 Capítulos del informe pendientes

Además de las 10 correcciones de `ANALISIS_MODELO_DATOS_TFG.md` §9, que son sobre lo ya escrito:

| Capítulo | Estado | Acción |
|---|---|---|
| 3 · Metodología | ❌ | Describir Scrum e instrumentos de recolección |
| 5 · Conclusiones y recomendaciones | ❌ | Al cerrar la implementación |
| 7 · Validación y resultados del piloto | ❌ | Requiere el piloto |
| 8 · Discusión de resultados | ❌ | Post-piloto |
| 9 · Aspectos éticos, legales y de privacidad | ❌ | **Datos de menores**: relevante para el tutor IA y las recomendaciones |
| 10 · Trabajo futuro y escalabilidad | ❌ | Roadmap post-TFG |
| 11 · Gestión del proyecto | ❌ | Sprints, hitos, riesgos |
| 1 · Introducción · 2 · Marco teórico · 4 · Resultados · 6 · Implementación | ⚠️ Parcial | Completar y actualizar diagramas |

### 9.3 Brechas técnicas todavía abiertas

Reverificadas contra el código el 05/08/2026:

| Brecha | Gravedad | Evidencia |
|---|---|---|
| ~~**Expiración de sesión: el informe exige 60 min, el sistema tiene 12 h**~~ | ~~ALTA~~ ✅ | **Resuelto el 13/09/2026 (D3).** No bajando la expiración absoluta —que habría echado al alumno a mitad de un examen de hasta 300 min— sino midiendo la **inactividad** real sobre `last_used_at`, que es lo que [758] pide. `SANCTUM_TOKEN_INACTIVITY_MINUTES=60` con el tope absoluto en 12 h |
| ~~**Log de incidentes del tutor IA**~~ | ~~ALTA~~ ✅ | **Resuelto el 13/09/2026 (D5).** Tabla `ai_tutor_incidents` y `GET /platform/ai-tutor-metrics` para el superadmin: el criterio del 75 % de [173] pasó de no calculable a número que se mira. Detalle en [§2 Aviso de IA e incidencias](#-aviso-de-ia-e-incidencias-del-tutor). **Nota:** cubre el tutor (chat y diagnóstico); las recomendaciones post-examen no registran incidencia, su rastro es `ai_recommendations.generated_by` |
| **Backups cifrados de la BD** | ALTA | Sin script ni documentación. Requisito no funcional de seguridad |
| **Documentación OpenAPI** | ~~ALTA~~ ✅ | Resuelto el 05/08/2026: `php artisan openapi:generate` produce el documento desde las rutas reales — eran 103 endpoints entonces, **122 al 13/09/2026**. Antes había 6 anotados a mano. No se edita a mano y no se desincroniza |
| ~~**Medición de cobertura ≥70%**~~ | ✅ | **líneas 91,36 % (4271/4675)**, métodos 71,08 %, clases 47,06 %, sobre 565 tests (03/10/2026). `phpunit.xml` excluye del cómputo las herramientas de desarrollo (`app/Console` y `app/Support/ApiSpec.php`), que nunca atienden a un usuario; con ellas dentro y antes de los tests nuevos era 77,80 %. Detalle, cómo medir y hallazgos en [`COBERTURA_TESTS.md`](COBERTURA_TESTS.md). |
| **HTTPS/TLS documentado** | MEDIA | Lo resuelve Coolify, pero debe quedar escrito en `DEPLOY_COOLIFY.md` |
| **Monitoreo y alertas de caída** | MEDIA | Requisito no funcional de disponibilidad; sin Sentry ni equivalente |

### 9.4 Estado de cierre (registro añadido; no sustituye lo anterior)

El proyecto está construido y desplegado: **no queda ninguna decisión de diseño por tomar** y las tablas de
arriba se conservan como historial, no como lista de dudas. Lo que sigue sin ser código —y por tanto no se
resuelve con un commit— está en [`CHECKLIST_PENDIENTES.md`](CHECKLIST_PENDIENTES.md) (secciones 6 y 7: capítulos
del informe, anexos, piloto con usuarios) y se cierra con evidencia externa, no con una decisión.

Cuestiones que figuraban como abiertas y quedan resueltas por el estado actual del código:

| Tema | Resolución |
|---|---|
| Editar/borrar preguntas de un examen ya entregado (`COBERTURA_TESTS.md` §6.4) | **Resuelto.** `QuestionController` responde 409 si el examen ya tiene intentos y el cambio toca lo que puntúa (opciones, respuesta correcta, puntos); el enunciado sí se puede corregir |
| K7: «2–4 oraciones» frente al prompt | **Se ajusta el informe, no el prompt.** El tutor responde en **máximo 3 párrafos** (450 tokens; 650 en práctica) desde B7 (08/10/2026) |
| I-3: ¿error 503 o mensaje de reserva cuando la IA no responde? | **Se mantiene la reserva.** El chat devuelve una respuesta de reserva y registra la incidencia `model_error` (D5); el informe debe describir una reserva, no una caída |
| Quién revisa las respuestas cortas | **El docente**, con todo o nada (13/10/2026); el pendiente se ve por examen en `pending-reviews` |
| Qué ocurre si el alumno no envía al agotarse el tiempo | **El servidor entrega su último borrador** (13/10/2026) |
| Correo en producción | **Solo Resend.** No hay alternativa SMTP configurable |
