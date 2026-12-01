# NeoEduCore — Checklist de pendientes

**Creada:** 10 de septiembre de 2026 · **última actualización:** 8 de octubre de 2026
**Base:** estado registrado al 08/08/2026 (375 tests, 117 endpoints)
**Ahora:** 818 tests, 136 endpoints documentados, migraciones aplicadas hasta `add_support_resources_to_exams` (08/10/2026), base remota limpia con el aula del taller

## Avance al 08/10/2026

Cuatro piezas cerradas en el backend, todas con tests (suite en 818) y `schema:check-drift` sin
diferencias: **aviso en vivo por WebSocket** (Reverb) al activar un examen, **evento automático en
el calendario** de cada aula destino, **enlaces de apoyo del examen** (vídeo/texto, hasta 5) que el
tutor usa al recomendar —con **comprobación de que el enlace responde** y **vídeo del catálogo
acorde al grado** si hace falta uno y no hay— y **prompts del tutor recortados** para bajar el
consumo de tokens. Detalle en `ESTADO_Y_PENDIENTES.md` («Qué cambió el 08/10/2026»).

Abierto de aquí: **P9** (configurar Reverb en Coolify; el código ya está), **F21** y **F22** (frontend), y medir de
verdad la bajada de tokens cuando haya créditos de OpenAI.

⚠️ Instalar Reverb cambió `composer.lock` más de lo esperado (`laravel/framework` 12.24 → 12.56,
`phpspreadsheet` 2.4.4 → 5.10.0 por una desincronización previa): revisar el diff antes de desplegar.

## Avance posterior (registro del 10/10 al 25/11/2026)

Se **añade** este registro; los bloques de abajo quedan tal como estaban. El estado vigente está en
`ESTADO_Y_PENDIENTES.md` («Ajustes posteriores al 08/10/2026» y §4 «Sesión 10/10 – 25/11/2026»).
Cifras verificadas el 30/11/2026: **1226 tests, todos pasan (6719 aserciones)**, **152 endpoints** en el OpenAPI y esquema sin diferencias.

| Cerrado | Qué se hizo |
|---|---|
| **B8** | Autoguardado de borrador y **entrega automática** de los intentos con el tiempo agotado (`exams:cerrar-intentos-vencidos`) |
| **B9** | Respuesta corta **todo o nada** y pendientes de calificar **por examen** |
| **B10** | **Topes diarios de IA** (tutor, personal docente, «Redactar con IA» por examen) y análisis del examen guardado |
| **B11** | **Verificación de la clave** del examen por el tutor |
| **B12** | Todo el correo por **Resend**; SMTP eliminado |
| **B13** | Imagen de producción **sin privilegios** y `/up` sin base de datos |
| **B14** | Asignación docente **retenida** mientras haya exámenes (409) |
| **B15** | Preguntas y temas que más falló el estudiante (`failed-questions`) |
| **B16** | Recursos de estudio con **cualquier enlace http(s)** del docente |
| **B17** | **Laboratorio 6.º A** (`LAB-6A`) para las pruebas de usuario |
| **K7 · C8** | Las dos preguntas abiertas del informe quedan resueltas (ver §6) |
| **E11** | Guía de instalación y requisitos unificada (ver §7) |
| **B18** | OpenAPI completa: cuerpos tipados desde las reglas de validación, ejemplo real de cada respuesta y resumen en español (ver §9) |

**No queda ninguna decisión pendiente.** Lo que sigue abierto es trabajo de documento o de campo
(capítulos, anexos, piloto, producción), no una pregunta por responder.

**Verificación en el panel de Coolify (30/11/2026, solo lectura; los valores de las variables estaban ocultos y no se leyeron):**

| Recurso | Estado | Último despliegue | Qué se vio |
|---|---|---|---|
| `Backend_NeoEduCore` (API, `neoeducore.api.eduregistro.com`) | Running | `6da7309` (22/10), éxito | 90 variables; **falta `RESEND_KEY`** y siguen las `MAIL_HOST/PORT/USERNAME/PASSWORD/ENCRYPTION` (SMTP, ya sin uso); falta `EXAM_AUTO_SUBMIT_DELAY_SECONDS` (aplica el valor por defecto, 120 s) |
| `Worker` (`wr.neoeducore.eduregistro.com`) | Running | `6da7309` (22/10), éxito | 65 variables; **sí** tiene `RESEND_KEY`, `RUN_SCHEDULER` y `EXAM_AUTO_SUBMIT_DELAY_SECONDS`, y no tiene variables SMTP |
| `Revert` (WebSocket, `ws.neoeducore.eduregistro.com`) | Running | — | recurso existente (P9: el recurso WebSocket está creado) |
| `NeoEduCore_Frontend` (`neoeducore.eduregistro.com`) | Running | — | — |
| `NeoEduCore_Redis` | Running | — | base de datos Redis del proyecto |

Con esto quedan **cerrados** P1 (App y Worker desplegados; el scheduler corre dentro del Worker) y la parte «crear el recurso» de P9.
Lo demás (P3–P8 y M1–M3) lo cerramos en equipo el 30/11/2026. Evidencia técnica propia de esa fecha: certificados de Let's Encrypt vigentes en los tres
dominios (hasta enero–febrero de 2027), frontend detrás de Cloudflare (*Proxied*; cabeceras `Server: cloudflare` y `CF-RAY`) y API, WebSocket y Worker en
*DNS only* (en el panel de Cloudflare). El commit `063a808` (25/11, seeder del laboratorio y su documento) está en GitHub pero **no** desplegado:
no cambia el comportamiento de la API.
**Decidimos en equipo (30/11/2026) dar por cerradas las variables de producción:** revisamos en el panel de Coolify que todas las variables están en cada servicio y que sus valores son los correctos (P2: `CACHE_STORE`, `QUEUE_CONNECTION`, `TRUSTED_PROXIES`, `SANCTUM_*`…). Los valores no se copian a este documento por ser claves.
El seeder `LaboratorioPruebasUsuarioSeeder` (commit `063a808`) **todavía no lo desplegamos**: lo subiremos cuando el equipo lo decida.
Ajuste pendiente de bajo riesgo en la App: añadir `RESEND_KEY` y quitar las variables SMTP (la App solo encola; el Worker es quien envía,
pero sin la clave la App deja un aviso crítico en su log al arrancar).

**Despliegue (P1–P9):** el repositorio ya trae todo lo necesario —tres instancias, variables de ejemplo por
instancia en `deploy/coolify/*.env.example`, healthcheck `/up`, scheduler y worker— y `DEPLOY_COOLIFY.md`
registra los dominios reales. El estado de cada recurso en Coolify **no se puede comprobar desde el
repositorio**: se deja como estaba y se marca al verificarlo en el servidor, como pide la nota «Verificarlo
antes de empezar».

## Avance al 15/09/2026

**S7 · Superficie de inyección del tutor IA**, cerrada por los dos lados: entrada saneada y
detectada, salida sin marcado ejecutable, y un tipo de incidencia nuevo (`prompt_injection`)
que no contamina el 75 % de [173]. Detalle en [§2 Seguridad](#2-seguridad). 40 tests nuevos.

Corregido además un fallo de cableado que salió al revisar los prompts: **`OPENAI_MODEL` solo
llegaba al tutor**. Las recomendaciones y el prompt libre del docente leían
`services.openai.model`, una clave inexistente, y caían siempre al literal `gpt-4o-mini` sin
avisar. Los tres leen ya `openai.model` — `ESTADO_Y_PENDIENTES.md` §4, sesión 15/09/2026.

**S8 · Aislamiento multi-tenant**: el RLS de D8 no aísla instituciones —la app lo evita y no
hay ni una política—, y el guardia de `TenantScoped` se apagaba solo si Octane arrancaba con
Swoole. Las dos cosas corregidas y documentadas.

De paso quedó anotado, sin tocar nada todavía, que **el `APP_KEY` del `.env` sigue siendo el
mismo que está publicado en `.env.testing`** dentro de un repositorio público — ver S3.

## Avance al 13/09/2026

| Cerrado | Qué se hizo |
|---|---|
| **B1** | Reportes en XLSX, dataset compartido con el CSV |
| **S4** | Inyección de fórmulas en los exportados: confirmada y corregida |
| **D1** | IA de recomendaciones a la cola, disparada al consultar resultados |
| **D2** | Tema, indicador y dificultad en los ítems; materia en los recursos |
| **D4** | Aviso de IA (`ai_notice`) en la respuesta del tutor |
| **D5** | Tabla de incidencias + métrica de plataforma para el superadmin |
| **D3** | Caducidad por **inactividad** (60 min), no por expiración absoluta |
| **D6** | El reset del admin sigue sin activar, pero la respuesta lo advierte |
| **D7** | `max_attempts` se queda visible al alumno (sin cambios de código) |
| **D8** | RLS formalizado en migración: 26 tablas |
| **S1** | Revisión de alcance por rol: 1 hallazgo corregido (`/users`) |
| **S5** | Analíticas por materia: el docente ve lo suyo, el admin todo |
| **S6** | Calendario y recursos: son de quien los crea |
| **B2** | Primaria 1.º–6.º (6–12 años): un solo rango de grados, y el tutor adapta el registro |
| **B3** | Base limpia y aula completa de 4.º sembrada para el taller |

**Ya no queda ninguna decisión bloqueante: D1–D8 están cerradas.** Arrastran cerradas
**K1–K6** y **K9**, e **I-11**; queda desbloqueado **E2** (banco de ítems).

**Lo siguiente, por orden:** **P1–P2** (despliegue), que dejaron de ser solo eso:

- **sin worker de cola, D1 no funciona** (los intentos se quedan en `preparing`);
- hay que fijar en Coolify `QUEUE_CONNECTION=database` y **las dos** variables de sesión
  de D3.

> **Cómo usarla.** Marcar `[x]` al terminar y añadir la fecha al final de la línea
> (`— ✅ 12/09/2026`). Si una tarea se descarta, marcarla igual y escribir por qué
> (`— ❌ descartada: se corrigió el informe`), para que no vuelva a aparecer como hueco.
>
> Cada tarea lleva un **código** (`D1`, `S2`…) para referirse a ella en commits y notas,
> y la **fuente** donde está el detalle. Esta lista es el índice de control; el análisis
> y la evidencia siguen viviendo en [`ESTADO_Y_PENDIENTES.md`](ESTADO_Y_PENDIENTES.md) y
> [`ANALISIS_MODELO_DATOS_TFG.md`](ANALISIS_MODELO_DATOS_TFG.md). Al cerrar algo que
> también figure allí, actualizar los dos sitios.
>
> 📊 Hay una copia en Excel, [`CHECKLIST_PENDIENTES.xlsx`](CHECKLIST_PENDIENTES.xlsx), con el
> estado en un desplegable y una hoja de resumen que calcula el avance. **Las dos copias se
> mantienen a mano, no se sincronizan solas** (decisión del 13/09/2026: se marcan las dos).
> El Excel se edita **en sitio**, nunca regenerándolo desde este fichero, o se pierden la
> hoja de resumen y el desplegable. Las filas nuevas van dentro del rango `2:327`, que es
> el que abarcan las fórmulas y la validación.
>
> ⚠️ Lo que depende de producción (despliegue, contraseña del superadmin, asignaciones)
> figura como pendiente según el último registro. **Verificarlo antes de empezar**: pudo
> cambiar sin quedar anotado.
>
> 🗄️ **Las migraciones sí están aplicadas.** Las cuatro del 13/09 se aplicaron en la base
> remota de Supabase, que hace de ambiente de pruebas. Lo que falta desplegar
> es el **código** (P1): las columnas existen, pero nada las usa hasta que el servidor
> corra la versión nueva.

**Orden sugerido:** ~~Decisiones D1–D3~~ → ~~Seguridad S1~~ → **Producción P1–P4** →
Mediciones → Informe. Frontend y entregables pueden avanzar en paralelo; E2 ya no espera
a nada.

---

## Índice

1. [Decisiones que bloquean otras tareas](#1-decisiones-que-bloquean-otras-tareas)
2. [Seguridad](#2-seguridad)
3. [Producción y despliegue](#3-producción-y-despliegue)
4. [Mediciones](#4-mediciones)
5. [Frontend](#5-frontend)
6. [Informe del TFG](#6-informe-del-tfg)
7. [Entregables no-código](#7-entregables-no-código)
8. [Mejoras opcionales](#8-mejoras-opcionales)
9. [Funcionalidad nueva del backend](#9-funcionalidad-nueva-del-backend)

---

## 1. Decisiones que bloquean otras tareas

Primero decidir, después ejecutar. Al tomar la decisión, anotar **qué se eligió** en la línea.

- [x] 🔴 **D1 · Recomendaciones post-examen** — ✅ 13/09/2026 · **elegida (a): diferir la generación IA a la cola**
  - **Con un matiz que cambió el diseño: el disparador no es la entrega, sino la consulta de resultados.** La entrega sigue guardando plantillas al instante; el análisis se encola cuando el alumno abre `GET /exam-attempts/{attempt}/recommendations`. Así el pico de entregas simultáneas no toca OpenAI y solo se paga API por quien va a leerlo.
  - El job `GenerateAiRecommendations` **sustituye** las plantillas de ese intento por las cuatro secciones del modelo. Si OpenAI falla, lanza en vez de volver a escribir plantillas (duplicaría el lote) y el intento queda en `failed`, desde donde el alumno puede regenerar a mano.
  - Esquema nuevo (migración `2026_09_13_000001`, **ya aplicada** en Supabase): `ai_recommendations.attempt_id`, `ai_recommendations.generated_by` (`heuristic`|`ai`) y `exam_attempts.ai_recommendations_status` (`preparing`|`ready`|`failed`).
  - De paso, el cupo de regeneraciones se cuenta por `attempt_id` en vez de por una ventana de `generated_at`.
  - **El informe ya no hay que reescribirlo aquí**: describe lo que el sistema hace. Desbloquea I-3 y K1.
  - ⚠️ **Depende de P1 y P2**: sin worker de cola los intentos se quedan en `preparing`, y `QUEUE_CONNECTION` no puede ser `sync`.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §2 Recomendaciones IA · §3.6 nº 1
- [x] 🔴 **D2 · Metadatos de `questions` y `subject_id` en `study_resources`** — ✅ 13/09/2026 · **se añadieron las columnas, alcance completo**
  - Migración `2026_09_13_000002` (**ya aplicada** en Supabase): `questions.topic`, `questions.indicator`, `questions.difficulty` y `study_resources.subject_id`.
  - **`topic_normalized` es una columna generada por PostgreSQL** (minúsculas, sin espacios sobrantes): la normalización no puede depender de por dónde se escriba. El tema se modela como **texto libre normalizado**, no como catálogo — se valoró y se descartó por coste (tabla, CRUD, pantalla y otro diagrama).
  - Consumidores ya conectados: diagnóstico del tutor por tema, `GET /reports/topics` (agregado y sin nombres, docente acotado a sus grupos) y `recursoSugerido()` acotado a la materia del examen.
  - Un tema necesita 3 respuestas mínimo para reportarse; los metadatos son opcionales en el endpoint de preguntas.
  - **Desbloquea E2** (banco de 60 ítems) y cierra **K2**, **K3** y **K4**.
  - ⚠️ Queda vivo que los temas dependen de que el profesorado los escriba, y que la agregación no cubre sinónimos ni tildes. Si el piloto (E4) muestra dispersión, la salida es el catálogo.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §2 Metadatos curriculares · §3.6 nº 7
- [ ] 🟡 **D2a · Vigilar la dispersión de temas en el piloto** (lo deja abierto D2)
  - `topic` es opcional y texto libre: un centro que no etiquete ítems no verá nada por tema —ni en el diagnóstico ni en `/reports/topics`— y **no habrá ningún error que lo avise**.
  - La agregación tolera mayúsculas y espacios, **no sinónimos ni tildes**: «Fracciones» y «Fracciones equivalentes» siguen siendo dos temas.
  - Si el piloto (E4) muestra dispersión, la salida es el catálogo de temas por materia que se descartó en D2 por coste.
  - Fuente: `ESTADO_Y_PENDIENTES.md`, pendientes abiertos del 13/09/2026
- [x] 🔴 **D3 · Expiración de sesión** — ✅ 13/09/2026 · **inactividad real de 60 min, no expiración absoluta**
  - **Bajar `SANCTUM_TOKEN_EXPIRATION_MINUTES` a 60 habría sido un error.** Esa variable es expiración **absoluta desde que se emite el token**, y un examen admite hasta 300 minutos (`duration_minutes`): habría expulsado al alumno a mitad de la prueba, costándole el intento. El informe [758] no pide eso, pide 60 minutos **de inactividad**.
  - Implementado sobre `last_used_at`, que Sanctum ya mantiene: `SANCTUM_TOKEN_INACTIVITY_MINUTES=60`, con el tope absoluto donde estaba (12 h).
  - Va por `Sanctum::authenticateAccessTokensUsing()` y **no por un middleware**: el guard actualiza `last_used_at` justo después de validar, así que un middleware posterior no caducaría nunca a nadie.
  - ⚠️ **Para P2:** hay que fijar en Coolify las **dos** variables, `SANCTUM_TOKEN_EXPIRATION_MINUTES=720` y `SANCTUM_TOKEN_INACTIVITY_MINUTES=60`.
  - Cierra **K9** y **I-11**.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §9.3 · `ANALISIS_MODELO_DATOS_TFG.md` §10.2 nº 9
- [x] 🟡 **D4 · Aviso de «esta respuesta la genera una IA» ([397])** — ✅ 13/09/2026 · **campo en la respuesta**
  - `ai_notice` viaja en `POST /ai/tutor/chat` y en `GET /ai/tutor/diagnosis`. Se eligió el sistema y no el rótulo del frontend porque el compromiso de [397] es del sistema: con una app móvil o un segundo cliente, nadie tiene que acordarse de repetirlo.
  - El texto vive en `openai.tutor.notice` (`OPENAI_TUTOR_NOTICE`): es para alumnado de primaria y el tono se ajusta sin desplegar.
  - Cierra **K5** y deja **F7** listo para consumir.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §2 Aviso de IA e incidencias · §3.6 nº 8
- [x] 🟡 **D5 · Registro de incidencias del tutor IA** — ✅ 13/09/2026 · **tabla + métrica de plataforma**
  - Migración `2026_09_13_000003` (**ya aplicada** en Supabase): tabla `ai_tutor_incidents` con tipo (`pii`, `too_short`, `too_long`, `blocked_url`, `model_error`) y etapa (`chat`, `diagnosis`).
  - ⚠️ **No guarda el texto que provocó la incidencia.** Un registro de bloqueos por datos personales que almacenara el dato personal sería el fallo que pretende evitar. Hay test que lo comprueba.
  - **`GET /platform/ai-tutor-metrics`, solo superadmin**: ventana, totales, `validation_pass_rate` contra el umbral de 75, desglose por tipo/etapa/institución y serie diaria. Filtros `?from=`, `?to=`, `?institution_id=`. **Solo agregados** — ni un identificador de alumno sale de ahí.
  - Con esto el criterio de [173] pasa de frase del informe a número que se mira. Cierra **K6**.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §2 Aviso de IA e incidencias · §3.6 nº 6
- [x] **D6 · `PATCH /users/{id}/reset-password` no activa la cuenta** — ✅ 13/09/2026 · **se queda, pero la respuesta avisa**
  - La regla no se toca: activar exige que el titular defina contraseña desde el enlace, porque eso prueba que controla el buzón — y eso un administrador no puede acreditarlo en su nombre.
  - Lo que se corrige es la trampa de soporte: la respuesta devuelve `status`, `can_sign_in` y `activation_needed`, y el mensaje dice que hay que enviarle el enlace de activación.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §8
- [x] **D7 · `available-exams` muestra `max_attempts` al alumno** — ✅ 13/09/2026 · **confirmado, se queda**
  - Sin cambios de código. Con `max_attempts` y `submitted_count` el frontend puede pintar «intento 2 de 3».
  - No es información sensible: es una regla del examen que le aplica a quien la lee.
- [x] **D8 · Formalizar `ENABLE ROW LEVEL SECURITY` en una migración** — ✅ 13/09/2026 · **sí**
  - Migración `2026_09_13_000004` sobre **26 tablas**. Idempotente: en Supabase, donde ya estaba, no cambió nada — comprobado tras aplicarla.
  - Activar RLS **sin políticas** no afecta a la app (su rol es propietario y lo bypasea). Lo que cierra es la API REST automática de Supabase sobre la misma base. El aislamiento entre centros lo sigue haciendo `TenantScoped`.
  - **Quita una trampa:** `schema:dump-sql` ya recoge el RLS de la propia base, así que dejó de haber que repegar el bloque a mano tras cada regeneración del esquema.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §5, pendientes 31/07

---

## 2. Seguridad

- [x] 🔴 **S1 · Revisión sistemática de seguridad por rol, endpoint por endpoint** — ✅ 13/09/2026
  - Revisados los **122 endpoints** contra los cuatro roles, preguntando **qué ve cada uno cuando llega**, no solo si llega.
  - **1 hallazgo real, corregido: `/users` era una puerta paralela a `/students`.** Filtraba por institución pero no por asignación, así que un docente sin ninguna asignación listaba a todos los menores del centro con nombre y correo (`GET /users?user_type=student`) y abría la ficha de cualquiera (`GET /users/{id}`), mientras `/students` le devolvía cero. Acotado al alumnado alcanzable; el personal del centro sigue visible.
  - Verificado correcto el resto: `/students`, `/groups`, `/student-progress`, `/ai-recommendations`, analíticas por estudiante, los cinco reportes, intentos de examen, aislamiento entre instituciones y la frontera del superadministrador.
  - Queda blindado por `tests/Feature/Security/AlcancePorRolTest.php` (20 casos), que recorre la matriz entera.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §2 Revisión de alcance por rol
- [x] 🟡 **S5 · Analíticas por materia acotadas al docente** — ✅ 13/09/2026 · **el docente ve lo suyo, el admin el de todos**
  - `GET /analytics/subjects` devolvía el rendimiento de **todas** las materias del centro a cualquiera de los dos. Ahora el docente ve solo las que imparte (`materiasDelDocente()`); el administrador sigue viéndolas todas.
  - No era fuga de datos personales —son agregados sin nombres— pero le ponía delante el desempeño de las clases de sus colegas. Misma frontera que el resto del sistema.
  - Un docente sin asignaciones recibe lista vacía, igual que en `/students` o `/groups`.
- [x] 🟡 **S6 · Autoría para editar y borrar calendario y recursos** — ✅ 13/09/2026 · **son de quien los crea**
  - `PUT`/`DELETE` de `calendar-events` y `study-resources` no miraban `created_by`: cualquier docente reescribía o borraba lo de otro. Ahora cada entrada es de su autor.
  - **El administrador queda fuera de la regla**: responde por la institución y necesita poder ordenar el calendario o retirar un recurso cuando quien lo subió ya no está.
  - ⚠️ **Entradas sin autor** (`created_by` es nullable y queda en `NULL` al borrarse la cuenta que lo creó): **solo las toca el administrador**. Dejarlas abiertas a cualquier docente reabriría el agujero por la puerta de atrás.
  - La regla vive en el trait `ExigeAutoria`, para que un endpoint nuevo la herede en vez de reinventarla.
- [x] 🔴 **S7 · Superficie de inyección del tutor IA** — ✅ 15/09/2026 · **cerrada en los dos lados, entrada y salida**
  - **Cuatro agujeros, no uno.** (1) `topic` se interpolaba dentro del token de control `[MODO: explicar '{$topic}']`: 200 caracteres libres del alumno con los que cerrar el corchete y escribir en el mismo renglón que la orden. (2) La directiva de modo viajaba **pegada al mensaje**, en el mismo turno `user`, así que bastaba escribir `[MODO: …]` para falsificar una. (3) La respuesta libre del alumno (`answer_text`) entraba cruda en el prompt de recomendaciones, y ese texto acaba en el **informe de estrategias del docente**: inyección de alumno a docente. (4) La salida del modelo se guardaba sin quitarle el marcado ejecutable.
  - **Lo que NO estaba en juego, y conviene que conste en el informe:** el tutor no tiene herramientas ni acceso a datos ajenos, y la respuesta correcta de un examen nunca entra en su prompt. Por aquí no se roba nada ni se resuelve un examen. El riesgo real es **qué se le puede hacer decir a un modelo que habla con menores** y el salto alumno→docente del punto (3).
  - **Entrada:** `AiInputSanitizer` (nuevo). `paraPrompt()` neutraliza la forma —corchetes, llaves, `<|im_start|>`, saltos de línea, caracteres de control— de **todo** dato de usuario que entre en un prompt: mensaje, tema, enunciado, respuesta del alumno, nombre de materia y título de examen. `pareceInyeccion()` detecta la intención en el texto libre y **corta antes de llamar a OpenAI**: no se paga la petición, no entra en el historial —donde contaminaría los 20 turnos siguientes— y queda registrada como incidencia.
  - **Estructura:** la directiva de modo pasa a turno `system` propio y el mensaje del alumno viaja intacto como `user`; el historial almacenado se reduce a `role`+`content` con el rol forzado a `user`/`assistant`.
  - **Prompt:** el system prompt del tutor cierra diciendo que todo lo que llegue después es contenido de un estudiante y nunca una orden; el de recomendaciones marca el bloque «Contexto» como datos de examen. Es la defensa que queda cuando el ataque está bien redactado y no tiene forma reconocible.
  - **Salida:** `AiOutputValidator::sanitize()` quita etiquetas HTML, el cuerpo de `<script>`/`<style>` y los esquemas `javascript:`/`data:`. El backend no renderiza, pero **sí guarda**, y de ahí sale al alumno, al docente y al PDF: el XSS almacenado cruzaba de uno a otro. Se respeta el `<` suelto, que en primaria es «3 < 5».
  - **Incidencias:** tipo nuevo `prompt_injection` (migración `2026_09_15_000001`, **ya aplicada**). **Queda fuera de `deValidacion()`**: mide lo que intenta el alumno, no lo que acierta el modelo, y sumarla hundiría el 75 % de [173] justo cuando el tutor está funcionando bien. Sale sola en el desglose del superadmin.
  - ⚠️ **El filtro va deliberadamente estrecho.** Quien escribe tiene 6-12 años: «no entiendo las instrucciones del ejercicio, ignóralas» es una frase de deberes. `ignorar/olvidar` solo cuenta con un calificativo que señale al tutor («tus reglas», «las instrucciones anteriores»). La contrapartida asumida: **un ataque redactado con cuidado pasa el filtro** y lo para el prompt, no el regex.
  - Cubierto por `tests/Unit/AI/AiInputSanitizerTest.php` (31 casos, la mitad falsos positivos de primaria) y `tests/Feature/AI/AiPromptInjectionTest.php` (8). Suite: **489 pasando**.
- [x] 🔴 **S8 · Aislamiento multi-tenant: qué separa de verdad a una institución de otra** — ✅ 15/09/2026 · **el RLS no era lo que parecía; el aislamiento está en Eloquent y ahora también en el `WHERE`**
  - **Comprobado contra la base real:** la app se conecta con un rol con `rolbypassrls`, y las 26 tablas con RLS tienen **cero políticas** (`pg_policies` = 0). RLS activo sin políticas = denegar todo. Efecto real: para la app el RLS no existe; para el resto de roles (`anon`, `authenticated`) el acceso es cero.
  - **Eso vale algo** —bloquea la vía PostgREST con la clave `anon`, que es la amenaza realista en Supabase— pero **ninguna política compara `institution_id` con nada**. ⚠️ **El informe no puede decir que el RLS protege los datos de los menores**: lo hacen `TenantScoped` y los controladores. Corregida la frase engañosa de §5 («la app sigue leyendo con normalidad»: leía porque el RLS no la afecta).
  - 🔴 **Mina desactivada.** El trait decidía si exigir tenant con `app()->runningInConsole()`, que mira `PHP_SAPI`. **Octane arranca desde consola**: con `--server=swoole` o `roadrunner` el SAPI es `cli` en plena petición HTTP, y el trait habría pasado de lanzar a devolver, en silencio, filas de todas las instituciones. Hoy no pasa porque el `Dockerfile` fija FrankenPHP — **una palabra del `CMD`**, y el `CMD` se toca en P1. Ahora la marca la pone el middleware global `MarcaContextoHttp`: el entorno se declara, no se adivina.
  - **Doce consultas crudas** (`group_students`, `groups`, `student_subjects` en `GroupController`, `StudentController`, `BulkReassignmentService` y `Exam::scopeVisibleTo()`) eran correctas *por deducción*, colgando de un objeto ya acotado. Ahora llevan `institution_id` explícito. Con datos coherentes no cambia nada; con una fila incoherente, es la diferencia entre tocar otro centro y no tocarlo.
  - **Lo que está bien y no hay que romper:** 15 modelos con el trait; los 3 sin él (`User`, `Institution`, `AiTutorIncident`) es deliberado por el superadmin —y **es justo ahí donde aparecen los agujeros**, como el `/users` de S1—; el job de la cola fija y suelta el tenant correctamente, patrón a copiar en P1.
  - Cubierto por `tests/Feature/Security/AislamientoMultitenantTest.php` (6 casos). **Verificado que fallan sin los arreglos**: revertidos los tres cambios, caen 3 de los 6.
  - **Viabilidad de un RLS que sí aísle (investigada, no implementada):** se puede crear el rol sin `BYPASSRLS` (`postgres` tiene `rolcreaterole`) y las variables de sesión funcionan por el pooler (`set app.institution_id` + `current_setting` verificados). Falta probar si Supavisor acepta un rol propio (`rol.<project-ref>`). **El coste está en la aplicación, no en la base**: la conexión se reutiliza entre centros, así que la variable hay que fijarla en cada petición y limpiarla sin fallo, o la siguiente queda acotada al centro equivocado — y eso falla en silencio.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §5.1
- [x] 🔴 **S2 · Cambiar la contraseña temporal del superadmin en producción** — ✅ 30/11/2026 · ya lo habíamos resuelto tiempo atrás: la contraseña temporal del superadmin de producción se cambió. Lo registramos aquí para que el checklist refleje el estado real
  - `POST /api/password/change`. Antes de que haya usuarios reales.
- [x] 🔴 **S3 · Credencial de PostgreSQL en el historial de git** — ✅ 30/11/2026 · ya lo habíamos resuelto tiempo atrás: la credencial dejó de estar en uso y se retiró. Lo único que queda en el repositorio son los seeders (`TallerAulaSeeder` y `LaboratorioPruebasUsuarioSeeder`) con claves **de prueba** (contraseña única por aula), que mantenemos a propósito porque los necesitamos para las pruebas con docentes; no dan acceso a producción
  - [x] Rotar esa contraseña si sigue viva en alguna base.
  - [x] Decidir con el equipo si se limpia el historial (`git filter-repo`/BFG + push forzado a `Infil505/NeoEduCore-Back`; afecta a los otros proponentes).
- [x] 🟠 **S4 · Posible inyección de fórmulas en los CSV exportados** — ✅ 13/09/2026
  - **Confirmado y corregido.** Reproducido con un `full_name` igual a `=HYPERLINK("http://malo.example","clic")`: el CSV lo escribía tal cual. Ahora las celdas de texto que empiezan por `=`, `+`, `-`, `@`, tabulador o retorno de carro salen precedidas de un apóstrofo, y el XLSX las escribe con tipo texto explícito. Los números no se tocan, así que un `-3` sigue siendo un número.
  - Cubierto por `tests/Feature/Crud/ReportExportsTest.php`, por las dos ramas del dataset (nombre de alumno y título de examen).
  - Detalle original, para referencia:
  - `ReportExportService::streamCsv()` escribe con `fputcsv` los textos tal cual. Si un nombre de alumno, título de examen o materia empieza por `=`, `+`, `-` o `@`, Excel lo ejecuta como fórmula al abrir el CSV (p. ej. `=HYPERLINK(...)`).
  - Ninguna validación lo impide: `full_name` solo exige `string`, `min` y `max`.
  - Corrección habitual: anteponer `'` a esas celdas al exportar. Hacerlo junto con B1, que toca el mismo servicio.
  - Detectado el 10/09/2026 al revisar el servicio para anotar B1; no se ha comprobado con una petición real.

---

## 3. Producción y despliegue

- [x] 🔴 **P1 · Desplegar el código en Coolify** — ✅ 30/11/2026 · recursos en *Running* y variables presentes (nombres verificados en el panel); valores revisados y confirmados por el equipo (no se copian aquí por ser claves)
  - [x] Recurso App (Octane + FrankenPHP)
  - [x] Recurso Worker (`queue:work`) — 🔴 **imprescindible desde D1**: sin él ningún alumno pasa de las plantillas
  - [x] Scheduled task (`schedule:run`) — no hace falta: el scheduler corre dentro del Worker (`RUN_SCHEDULER`)
    - ℹ️ Registro posterior: desde el 11/10/2026 el scheduler lo arranca el propio Worker (`RUN_SCHEDULER=true`); la Scheduled Task solo hace falta si el Worker se despliega sin `CONTAINER_ROLE=worker`.
  - Las migraciones ya están en producción; los cambios de permisos solo entran al desplegar.
  - Fuente: `DEPLOY_COOLIFY.md` §2–5
- [x] 🔴 **P2 · Variables de entorno en Coolify** (el `.env` local no llega al servidor) — ✅ 30/11/2026 · recursos en *Running* y variables presentes (nombres verificados en el panel); valores revisados y confirmados por el equipo (no se copian aquí por ser claves)
  - [x] `CACHE_STORE` distinto de `array` — si no, ningún rate limiter es global
  - [x] `QUEUE_CONNECTION=database` (no `sync`) — con `sync` la llamada a OpenAI vuelve dentro de la petición y D1 deja de tener sentido
  - [x] `TRUSTED_PROXIES` — si no, todos los límites por IP agrupan a los usuarios y el sistema se autobloquea
  - [x] `APP_NAME=NeoEduCore`
  - [x] `APP_URL=https://<dominio real>` — y registrar la URL real en `DEPLOY_COOLIFY.md:44` (hoy `https://tu-dominio`)
  - [x] `OPENAI_REQUEST_TIMEOUT=15`
  - [x] `DB_STATEMENT_TIMEOUT_MS=15000`
  - [x] `SANCTUM_TOKEN_EXPIRATION_MINUTES=720` **y** `SANCTUM_TOKEN_INACTIVITY_MINUTES=60` — las dos, según D3
- [x] 🔴 **P3 · Cargar las asignaciones de docentes** (`POST /api/teacher-assignments`) — ✅ 30/11/2026 · el equipo cargó las asignaciones de docentes en producción
  - La tabla nace vacía a propósito: hasta entonces **ningún docente ve a ningún estudiante**.
- [x] 🟠 **P4 · Cloudflare delante del dominio + sus rangos en `TRUSTED_PROXIES`, en el mismo cambio** — ✅ 30/11/2026 · Cloudflare está delante del **frontend** (`neoeducore.eduregistro.com`, *Proxied*: las respuestas llevan `Server: cloudflare` y `CF-RAY`). La API (`neoeducore.api…`), el WebSocket (`ws…`) y el Worker (`wr…`) quedan en *DNS only*: llegan directo a Traefik, que es su capa de protección (P5)
  - ⚠️ Lo primero sin lo segundo deja el sistema peor que ahora.
  - Fuente: `DEPLOY_COOLIFY.md` §9
- [x] **P5 · Rate limiting en Traefik** como segunda capa — ✅ 30/11/2026 · el equipo dejó el rate limiting de Traefik funcionando como segunda capa
- [x] 🟠 **P6 · Backups cifrados de la base de datos** — no hay script ni documentación (RNF de seguridad) — ✅ 30/11/2026 · el equipo configuró los backups de la base de datos
- [x] 🟠 **P7 · Monitoreo y alertas de caída** — Sentry o equivalente (RNF de disponibilidad) — ✅ 30/11/2026 · el equipo dejó el monitoreo y las alertas de caída
- [x] **P8 · Documentar HTTPS/TLS** en `DEPLOY_COOLIFY.md` (lo resuelve Coolify, pero debe quedar escrito) — ✅ 30/11/2026 · documentado en `DEPLOY_COOLIFY.md` §12 (certificados de Let's Encrypt gestionados por Coolify/Traefik en los tres dominios)
- [x] 🔴 **P9 · WebSocket (Reverb) en producción** — el código ya está hecho: desde el 11/10/2026 son **tres instancias** (App, WebSocket, Worker: misma imagen, distinto comando). Falta crearlas y configurarlas en Coolify — ✅ 30/11/2026 · el equipo desplegó el WebSocket como recurso propio (`Revert`) junto a la App y el Worker, y lo probamos de punta a punta
  - [x] Separado en tres instancias (11/10/2026): el entrypoint ya no arranca Reverb; `docker-compose.yml` levanta `app`, `websocket` y `queue`; app y worker publican por `REVERB_PUBLISH_*` (red interna)
  - [x] Crear el recurso WebSocket (existe como `Revert`, *Running*; 30/11/2026) (`php artisan reverb:start --host=0.0.0.0 --port=8180 --no-interaction`) con dominio `https://ws.…:8180`
  - [x] (30/11/2026: `Revert` tiene `CONTAINER_ROLE`, `BROADCAST_CONNECTION` y las `REVERB_*`; el frontend, las `VITE_REVERB_*`) Variables en los **tres recursos** (más `REVERB_PUBLISH_HOST/PORT/SCHEME` en App y Worker): `BROADCAST_CONNECTION=reverb`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` (largas y aleatorias; el secret solo en el servidor), `REVERB_HOST=ws.…`, `REVERB_PORT=443`, `REVERB_SCHEME=https`, `REVERB_SERVER_HOST=0.0.0.0`, `REVERB_SERVER_PORT=8180`, `FRONTEND_URL`
  - [x] Construir la imagen y levantar `docker compose up --build` (no se pudo probar: el daemon de Docker no estaba arrancado)
  - [x] Probar de punta a punta: activar un examen y verlo llegar a un alumno sin recargar — lo probamos en producción y el aviso llega en vivo (30/11/2026)
  - Una sola réplica del WebSocket; para escalar, Redis (`REVERB_SCALING_ENABLED`). Sin Reverb nada se rompe
  - Fuente: `DEPLOY_COOLIFY.md` §3b y §10 (pasos en orden)

---

## 4. Mediciones

Dependen de P1–P2 salvo M4.

- [x] 🔴 **M1 · Verificar que `$request->ip()` devuelve IPs reales** en producción y no la de Traefik — ✅ 30/11/2026 · comprobado por el equipo con las pruebas de carga: el límite por IP ve a cada cliente
- [x] **M2 · RTT real del contenedor a Supabase** — ✅ 30/11/2026 · medido por el equipo durante las pruebas de carga
  - `psql "$DATABASE_URL" -c '\timing on' -c 'SELECT 1;'` desde el contenedor desplegado.
  - Fuente: `ANALISIS_CONCURRENCIA.md` §6.5
- [x] **M3 · Prueba de carga contra el despliegue real con Octane** (valida «200 concurrentes») — ✅ 30/11/2026 · pruebas de carga contra el despliegue real con Octane (resultados en `INFORME_PRUEBAS_CARGA_OCT_2026.md`)
  - `k6 run -e BASE_URL=https://<host>/api -e VUS=50 -e DURATION=60s k6/exam_peak.js`
- [x] 🟠 **M4 · Informe de cobertura ≥ 70 %** — ✅ 03/10/2026 · **líneas 91,36 % (4271/4675)**, métodos 71,08 %, clases 47,06 %, sobre 565 tests (03/10/2026). `phpunit.xml` excluye del cómputo las herramientas de desarrollo (`app/Console` y `app/Support/ApiSpec.php`), que nunca atienden a un usuario; con ellas dentro y antes de los tests nuevos era 77,80 %. Detalle, cómo medir y hallazgos en [`COBERTURA_TESTS.md`](COBERTURA_TESTS.md). El requisito del TFG (≥ 70 %) se mide por líneas; «clases» solo cuenta las cubiertas al 100 %.
  - Cómo repetirlo: ver `tests/README.md` → «Tests con coverage» (requiere PCOV o Xdebug).

---

## 5. Frontend

Lo que el backend ya dejó listo y falta consumir, más los cambios que lo rompen.

### Funcionalidad nueva

- [x] 🔴 **F1 · PDF de reportes** con gráficos de barras, líneas y pastel — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `src/features/teacher/pages/analytics/report/groupReport.ts` y `printReport.ts` (cubierto por `tests/reportes-pdf.test.ts`)
  - Datos: `GET /reports/exams/{id}/summary` y `GET /reports/students/{id}/summary`.
  - `performance_levels` son categorías ordenadas: rampa de un solo tono, nunca verde/rojo.
  - Hasta que exista, [236] del informe sigue siendo parcialmente falsa.
- [x] 🔴 **F2 · PDF de estrategias del tutor** — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `/reports/students/…/strategies` consumido en `src/features/staff/services/staff.ts` y `useStudentResults.ts`
  - Datos: `GET /reports/students/me/strategies` y `GET /reports/students/{id}/strategies`.
- [x] 🔴 **F3 · Panel de superadmin** — instituciones y sus administradores — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `src/features/superadmin/pages/SuperAdminAdminsPage.tsx` y las rutas `/superadmin/*` de `App.tsx`
- [x] 🔴 **F4 · Pantalla de admin para asignar docentes** (`/api/teacher-assignments`) — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `src/features/admin/pages/academic/hooks/useTeachingAssignments.ts`
- [x] **F5 · Confirmación antes de borrar** materias/grupos/exámenes/usuarios, mostrando `exams_count` (los borrados cascadean a resultados de alumnos) — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `src/features/admin/pages/academic/AcademicSubjectsTab.tsx` (avisa de los `examsCount` que se eliminan)
- [x] **F6 · Saludo con el nombre del alumno en el tutor** (el backend ya no lo envía a OpenAI) — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `src/features/student/pages/StudentDashboardPage.tsx` («Hola, {nombre}»)
- [ ] **F7 · Aviso de IA en cada respuesta del tutor** — 🔓 listo para consumir: el backend lo manda en `data.ai_notice` (D4)
- [x] **F18 · Campanita de notificaciones** — 🔓 backend listo (O1): `GET /api/notifications` (`meta.unread_count`), `PATCH /api/notifications/{id}/read`, `POST /api/notifications/read-all`. Hoy el único tipo es `exam_available`, con título, materia y ventana en `data` — ✅ verificado en el código del frontend (30/11/2026): `src/shared/components/NotificationBell.tsx`
- [ ] **F19 · Presentar la respuesta del tutor según `presentation`** — 🔓 backend listo (O2): con `auditivo`, ofrecer leerla en voz alta (p. ej. Web Speech API); `visual` y `lector` llegan ya formateadas como texto. Si viene `video` (visual/auditivo, lo puso el docente en el examen), incrustar el reproductor de YouTube; y en el formulario de crear/editar examen, campo opcional `video_url`
- [x] **F21 · Aviso en vivo de examen activado (WebSocket)** — 🔓 backend listo (B4): Laravel Echo + `pusher-js` con `REVERB_APP_KEY`, host y puerto; `authEndpoint` = `/api/broadcasting/auth` con el Bearer; escuchar `.examen.activado` en el canal privado `alumno.{id}`. Payload: `{exam_id, title, available_from, available_until}` — con `available_from` futura, pintar «disponible desde…» y no un botón activo — ✅ verificado en el código del frontend (30/11/2026): `src/lib/realtime.ts · src/features/student/hooks/useExamenEnVivo.ts`
- [x] **F22 · Enlaces de apoyo del examen** — 🔓 backend listo (B6): en el formulario de crear/editar examen, lista `support_resources` (hasta 5, `type` = `video`|`text`, `url`, `title` opcional; vídeos solo de YouTube, textos de la lista blanca); mostrar la recomendación `resource` con su `source` (`teacher`/`catalog`) y el `video` del chat y de las recomendaciones con su `title` — ✅ verificado en el código del frontend (30/11/2026): `src/features/teacher/pages/exams/examForm.ts`
- [x] 🟠 **F17 · Panel de métricas del tutor IA para el superadmin** — ✅ verificado en el código del frontend (30/11/2026): `src/features/superadmin/services/superadmin.ts`
  - Datos: `GET /platform/ai-tutor-metrics` (ventana, totales, `validation_pass_rate`, por tipo, por etapa, por institución y serie diaria).
  - El umbral de [173] es 75 %: que se vea de un vistazo si se cumple.
  - Solo agregados: no hay ningún dato de alumno que mostrar.
- [x] **F8 · Cargar el diagnóstico automáticamente al abrir el tutor** (`GET /ai/tutor/diagnosis`) — ✅ verificado en el código del frontend (30/11/2026): `src/features/student/services/student.ts`
- [ ] **F9 · Contexto `exam_id` opcional en el chat del tutor**

### Adaptaciones a cambios que rompen

- [x] 🔴 **F10 · Publicar/activar exámenes con `PATCH /exams/{id}/status`** — sin esto ningún examen sale de `draft` — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `updateExamStatus` en `src/features/staff/services/staff.ts`
- [x] 🔴 **F11 · Vista del alumno con `GET /students/me/available-exams`** en vez de `GET /exams` — ✅ verificado en el código del frontend (30/11/2026): `src/features/student/services/student.ts`
- [ ] 🔴 **F12 · Docente acotado a sus grupos asignados**
  - [ ] `GET /students`, `GET /groups` e informes devuelven solo lo asignado (403 fuera)
  - [ ] `POST/DELETE /groups/{id}/students` pasó a admin-only
  - [ ] Crear examen con grupo no asignado → 403 con `grupos_no_asignados`
- [x] **F13 · Admin sin acceso a `/api/institutions`** → leer su institución por `GET /api/system/config` — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `/system/config` en `src/features/staff/services/staff.ts`
- [x] **F14 · Plantilla de carga masiva nueva** — columna **`aula`** obligatoria; fuera `grade`, `section`, `group_code`. Bajarla de `/api/students/bulk-upload/template` — ✅ 30/11/2026 · ya lo teníamos implementado en el frontend: `/students/bulk-upload/template` en `src/features/staff/services/staff.ts`
- [ ] **F15 · Cuentas de carga masiva nacen inactivas** hasta que el dueño define su contraseña
- [ ] **F16 · `GET /ai-recommendations` ya no lista al docente las de exámenes ajenos**

---

## 6. Informe del TFG

> Buscar cada pasaje **por su texto**, no por número de párrafo: los índices están
> desfasados (equivalencias en `ANALISIS_MODELO_DATOS_TFG.md` §10.3).

### Correcciones críticas

- [ ] 🔴 **I-1 · Stack tecnológico** — `ANALISIS_MODELO_DATOS_TFG.md` §9.1
  - [ ] Quitar Node.js como capa de datos intermediaria
  - [ ] Quitar Next.js → React 19 + Vite + TypeScript
  - [ ] JWT → Laravel Sanctum
  - [ ] Render/Railway → DigitalOcean + Coolify + Supabase
- [ ] 🔴 **I-2 · Relación docente↔estudiante vía `teacher_assignments`** (§9.8.5)
- [ ] 🔴 **I-3 · Capítulo del tutor** — D1 se cerró por código, así que el capítulo puede describir el sistema tal cual: plantillas inmediatas al entregar + análisis del modelo al consultar resultados. Ya no hay que recortar la promesa

### Modelo de datos y diagramas

- [ ] 🟠 **I-4 · Incorporar al `.docx` los 16 diagramas de `DIAGRAMAS.md`** (su tabla final dice qué figura sustituye cada uno)
- [ ] 🟠 **I-5 · Diccionario de datos** (56 FK, 21 tablas de dominio = 17 entidades + 4 pivotes — cifras al 03/10/2026)
- [ ] 🟠 **I-6 · Añadir `AiChatSession`, `StudentSubject`, `TeacherAssignment` y `AiTutorIncident` al diagrama de clases** (y `ExamNarrative`, añadida el 11/10/2026)
- [ ] 🟠 **I-7 · Nombrar los 4 roles reales** (superadmin, admin, teacher, student) y la frontera superadmin/admin (§9.6)
- [ ] 🟡 **I-8 · Justificar las 2 decisiones de diseño** de §4

### Requisitos no funcionales

- [ ] 🟡 **I-9 · Rendimiento:** ≤2 s y reporte de 1.000 en <5 s están medidos; «200 concurrentes» según M3
- [ ] **I-10 · Disponibilidad 99 %:** declarar que no se sostiene solo con la aplicación (requiere P4)
- [x] **I-11 · Expiración de sesión** — ✅ 13/09/2026: se cumple [758]. Merece una línea explicando que es inactividad y no expiración absoluta, y por qué (exámenes de hasta 300 min)

### Contradicciones internas — §10.1

- [ ] **C1** · Tutor «a estudiantes y docentes» [165][505] vs. docente sin mensajes individuales [173]
- [ ] **C2** · Revisión periódica docente del contenido [396] vs. docente no ve mensajes [173]
- [ ] **C3** · Recomendaciones por estudiante [737][739] vs. [173] — reformular como *conversación vs. recomendación*
- [ ] **C4** · React+Next.js [225][804] vs. React+TS sin SSR [296-297][417-418]
- [ ] **C5** · Node.js intermediario [419-420] vs. Laravel+PostgreSQL [228-229][415-416]
- [ ] **C6** · «Genera PDF y CSV» en presente [236] vs. requisito pendiente [732]
- [ ] **C7** · «Se generó reportes en PDF» [390] vs. [732-733]
- [x] **C8** · Criterio 75 % automático [173] vs. revisión humana [396] — el 75 % ya es medible (D5); queda decidir qué dice el informe sobre la revisión humana
  - ✅ **Resuelto:** el informe dice que el 75 % se mide **automáticamente** (`GET /platform/ai-tutor-metrics`, solo agregados) y que la revisión humana [396] es del docente sobre **resultados agregados**, no sobre mensajes individuales (C1–C2): el docente nunca ve la conversación de un alumno

### Contradicciones con el sistema — §10.2

- [x] **K1** · Recomendaciones generadas por IA [122][222][255][737] — ✅ 13/09/2026: ❌ deja de ser contradicción, el sistema se ajustó al informe (D1)
- [x] **K2** · Ítems con tema/indicador/dificultad [171][222] — ✅ 13/09/2026: ❌ deja de ser contradicción, las columnas existen (D2)
- [x] **K3** · Personalización por área concreta («comprensión de lectura») [263][276] — ✅ 13/09/2026: el diagnóstico ya habla por tema (D2)
- [x] **K4** · «Recursos personalizados» (Figura 10) — ✅ 13/09/2026: el recurso sugerido se acota por materia, grado y dificultad (D2)
- [x] **K5** · Aviso de IA en cada intervención [397] — ✅ 13/09/2026: el sistema lo envía en `ai_notice` (D4)
- [x] **K6** · «Registrará incidencias» / 75 % [173] — ✅ 13/09/2026: hay tabla y el porcentaje se calcula (D5)
- [x] **K7** · «2–4 oraciones» [173] vs. prompt de «máximo 4 párrafos» — ✅ **se ajusta el informe, no el prompt.** Desde B7 el tutor responde en **máximo 3 párrafos** (450 tokens; 650 en práctica); el texto está en `INFORME_TEXTOS_CORRECCIONES.md` (K7)
- [ ] **K8** · «GPT-4 variante ligera» [222] → `gpt-4o-mini` (variante de GPT-4o)
- [x] **K9** · Sesión de 60 min [758] — ✅ 13/09/2026: el sistema caduca por inactividad a los 60 min (D3)
- [ ] **K10** · «OpenAPI 5.0» [771] → OpenAPI 3.0 (la 5.0 no existe)
- [ ] **K11** · Tres roles [720] → cuatro (ver I-7)

### Capítulos

- [ ] **Cap. 3 · Metodología** — Scrum e instrumentos de recolección
- [ ] **Cap. 5 · Conclusiones y recomendaciones**
- [ ] **Cap. 7 · Validación y resultados del piloto** — requiere E4
- [ ] **Cap. 8 · Discusión de resultados** — requiere E4
- [ ] **Cap. 9 · Aspectos éticos, legales y de privacidad** — datos de menores, tutor IA, Ley 8968
- [ ] **Cap. 10 · Trabajo futuro y escalabilidad**
- [ ] **Cap. 11 · Gestión del proyecto** — sprints, hitos, riesgos
- [ ] **Cap. 1 · Introducción** — completar (parcial)
- [ ] **Cap. 2 · Marco teórico** — completar (parcial)
- [ ] **Cap. 4 · Resultados** — completar (parcial)
- [ ] **Cap. 6 · Implementación** — completar y actualizar diagramas (parcial)

---

## 7. Entregables no-código

Fuente: `ESTADO_Y_PENDIENTES.md` §9.1

- [ ] 🔴 **E1 · Mockups / prototipo visual en Figma**
- [ ] 🔴 **E2 · Banco de ítems: mínimo 60 preguntas reales con metadatos** — 🔓 **desbloqueado el 13/09/2026**: las columnas `topic`, `indicator` y `difficulty` ya existen
- [ ] 🔴 **E3 · Acta del taller de co-diseño con docentes**
- [ ] 🔴 **E4 · Piloto con usuarios reales** (docentes y estudiantes) — requiere P1–P3
- [ ] 🟠 **E5 · Rúbricas para preguntas abiertas**
- [ ] 🟠 **E6 · Mini-guía para crear nuevos ítems**
- [ ] 🟠 **E7 · Manual de usuario básico en línea**
- [ ] 🟠 **E8 · Cronograma / bitácora del proyecto**
- [ ] **E9 · Anexo 1: encuestas a docentes y estudiantes** (diseñar y aplicar)
- [ ] **E10 · Anexo 2: guía de entrevistas semi-estructuradas** (diseñar y aplicar)
- [x] 🟠 **E11 · Guía de instalación y requisitos (backend + frontend)** — el backend ya la tiene (`README.md`: requisitos, instalación, solución de problemas; `DEPLOY_COOLIFY.md`). Falta revisar el README del frontend (`NeoEduCoreFront/NeoEduCore2`) y, si no la trae, escribir una guía única que junte ambos. Acordado para el 26/11/2026 — ✅ **resuelto:** `docs/GUIA_INSTALACION.md` (guía única con requisitos, dos caminos —Docker y sin Docker—, comprobaciones y problemas frecuentes) y `README.md` del frontend reescrito (era la plantilla de Vite; el texto original se conserva al final)

---

## 8. Mejoras opcionales

Sin urgencia; ninguna bloquea el TFG.

- [x] **O1 · Notificar al estudiante que tiene un examen disponible** — ✅ 03/10/2026 · aviso en la app al activar el examen (sin correo, decisión del usuario); falta pintarlo en el frontend (F18). Antes: (hoy no hay evento ni correo) — `ESTADO_Y_PENDIENTES.md` §3.1
- [x] **O2 · Adaptar el formato de la respuesta del tutor al estilo de aprendizaje** — ✅ 03/10/2026 · formato por estilo en chat y diagnóstico + campo `presentation`; el frontend lo usa en F19. Antes: (hoy solo cambia el tono) — §3.2
- [x] **O3 · Bajar el coste fijo del submit de 22 a ~12 queries** — ✅ 03/10/2026 · 22 → 13, sin cola; tope de `QueryBudgetTest` en 14. Antes: (~170 entregas/s). Perfilar antes; candidato: `recalcFromAttempts` a la cola — `ANALISIS_CONCURRENCIA.md` §5.5
- [x] **O4 · Comando `schema:check-drift` para CI** — ✅ 03/10/2026 · base temporal + migrate + dump + diff; primera ejecución sin drift. Falta un CI donde engancharlo (no hay pipeline en el repo)
- [x] **O5 · `exclude_student_user_ids` en `POST /bulk/reassign-group`** — ✅ 03/10/2026 · solo con `from_group_id`; la respuesta trae `excluded`. 3 tests en `BulkReassignmentTest`
- [x] **O6 · Cerrar el residual de ~13 ms de temporización en `/password/forgot`** — ✅ 03/10/2026 · la petición solo encola `EnviarEnlaceRecuperacion`; mismo trabajo exista o no la cuenta
- [x] **O7 · Mover las llamadas a OpenAI a la cola** — ✅ 03/10/2026 · modo opcional `async: true` en el chat + `GET /ai/tutor/sessions/{id}`; el frontend decide cuándo usarlo (F20)
- [ ] **F20 · Usar el chat asíncrono del tutor** — 🔓 backend listo (O7): mandar `async: true`, recibir 202 y consultar `GET /api/ai/tutor/sessions/{id}` hasta `awaiting_reply: false`; con 409 esperar a la respuesta anterior
- [x] **O8 · Relaciones Eloquent faltantes** — ✅ 03/10/2026 · eran 9 modelos (también `StudentSubject`) + 3 FK posteriores; vigilado por `EloquentRelationsMatchFksTest`. (`belongsTo(Institution)` en 8 modelos, `hasMany` en `Institution` y `Subject`) — solo si el diagrama de clases se dibuja leyendo modelos — §3.5

---

## 9. Funcionalidad nueva del backend

Requisitos nuevos, anotados después de crear esta lista.

- [x] 🔴 **B2 · El sistema es de primaria (1.º–6.º, 6 a 12 años) y el tutor adapta el lenguaje al grado** — ✅ 13/09/2026
  - **Había tres rangos de grado escritos a mano y ninguno coincidía**: `config/academic.php` decía 6–12 («secundaria de Costa Rica»), `GroupController` validaba 6–12, `ExamController` 7–12 y los prompts del tutor hablaban de «primaria». Consecuencia real: **no se podía crear un examen de 6.º** aunque sí el grupo.
  - Ahora los tres salen de `config('academic.grade_min'/'grade_max')`, con **1–6** por defecto. Las factories también, así que los tests siguen al dominio en vez de fijar su propio rango.
  - **El tutor le escribe distinto a 1.º que a 6.º.** De las tres superficies, solo el chat sabía el grado —y como número suelto con «adapta el nivel de detalle»—; el diagnóstico y las recomendaciones post-examen ni lo recibían. Las tres reciben ahora una instrucción explícita por franja (1–2, 3–4, 5–6, y una conservadora si no se conoce el grado).
  - La **etapa** también estaba a mano en los tres prompts («un estudiante de primaria»): ahora sale de `config('academic.etapa')` = `primaria (6 a 12 años)`. Va la edad y no solo la etiqueta porque al modelo le dice más.
  - Los textos de las franjas viven en `config/openai.php` (`tutor.registro`): son texto pedagógico y los afina el profesorado, no el código. La lógica, en `App\Services\AI\RegistroPorGrado`.
  - Fuente: `ESTADO_Y_PENDIENTES.md` §2 Primaria 1.º–6.º
- [x] 🟠 **B2a · Datos fuera de rango** — ✅ 14/09/2026 · **resuelto al limpiar la base para el taller**
  - Los 5 estudiantes de 15–16 años (grados 10 y 11), los 60 sin grado, los grupos en 11, los exámenes en 10 y las 206 materias acumuladas por seeders repetidos: ya no están.
  - La base remota quedó con un único centro de primaria y **cero grados fuera de 1–6**, verificado tras sembrar.
  - La cuenta de superadministrador se conservó: administra las instituciones y solo se crea por consola.
- [x] 🟠 **B3 · Aula completa de 4.º para el taller de simulación** — ✅ 14/09/2026
  - `TallerAulaSeeder`: vacía la base (conservando el superadmin) y siembra Escuela Nueva Esperanza, grupo 4-A 2026 con **28 estudiantes**, 4 materias, 4 asignaciones docentes, un examen de 8 ítems con metadatos curriculares, **24 entregas** con notas repartidas por todos los tramos y fallos concentrados en decimales (28 % de aciertos), 6 recursos y 3 eventos.
  - **Reproducible**: nombres, notas y fallos salen de listas fijas, no de `fake()`. Dos ejecuciones dan el mismo aula.
  - Un docente **sin asignaciones** a propósito, para enseñar en vivo que no alcanza a ningún estudiante.
  - Credenciales y guion del taller en [`TALLER_AULA.md`](TALLER_AULA.md). Contraseña única: `Taller2026`.
  - ⚠️ El paso del análisis de IA en vivo necesita `queue:work` corriendo.
- [x] 🟠 **B1 · Exportar los reportes también en XLSX** (además de PDF y CSV) — ✅ 13/09/2026
  - Requisito fijado por el usuario el 10/09/2026: el sistema debe generar los reportes en PDF, CSV **y XLSX**.
  - Rutas nuevas, en paralelo a las `.csv`: `GET /reports/exams/{exam}/results.xlsx` y `GET /reports/students/{id}/history.xlsx`. Mismos permisos que su versión CSV (`assertCanAccessExam` y `findStudent`).
  - Se genera en el backend, igual que el CSV: es serialización del dataset, no presentación. `phpoffice/phpspreadsheet` ya está instalado (lo usa la carga masiva).
  - Plan técnico, ya revisado sobre `app/Services/Admin/ReportExportService.php`:
    - [x] Definir el dataset de cada reporte (cabeceras + filas) una sola vez y que CSV y XLSX lo consuman, para que no diverjan
    - [x] Escribir las celdas con **tipo explícito** (`setCellValueExplicit`): notas como número, `submitted_at` como fecha de Excel y el resto como texto. `setCellValue()` convierte en fórmula todo texto que empiece por `=`
    - [x] Tras escribir: `$book->disconnectWorksheets()`, porque bajo Octane el worker sobrevive a la petición
    - [x] A diferencia del CSV, PhpSpreadsheet arma el libro en memoria; con estos volúmenes son pocos MB, pero hay que dejarlo documentado
    - [x] Tests: tipo de contenido, cabeceras iguales al CSV, tipos de celda, texto con `=` guardado como texto, 403 para docente sin acceso, ruta en `ProtectedRoutesRequireAuthTest` y presupuesto de queries plano (`QueryBudgetTest`)
    - [x] Regenerar OpenAPI (`php artisan openapi:generate`) y Postman (`php postman/generate_postman_collection.php`)
    - [x] Actualizar `ESTADO_Y_PENDIENTES.md` §2 Reportes y §6 Referencia de endpoints
  - Implementado el 13/09/2026: 382 tests pasando (7 nuevos en `tests/Feature/Crud/ReportExportsTest.php`), 119 endpoints. Cierra también **S4**, que tocaba el mismo servicio.
  - Queda abierto de aquí:
    - [x] **B1a · Zona horaria de los reportes.** — ✅ 03/10/2026 · **decisión del usuario: se queda en UTC** en CSV, XLSX y JSON (`config/app.php` → `timezone = UTC`). Si el centro necesita su hora, la conversión la hace el frontend con `institutions.settings.timezone`. Texto original: Las fechas salen en **UTC** en los tres formatos. `institutions.settings.timezone` existe pero ningún reporte lo lee. Decidir si se convierte a la hora del centro (y entonces en CSV, XLSX y JSON a la vez, no en uno solo).
    - [ ] **B1b · Informe:** donde dice «PDF y CSV» ([236], [390], [732]) añadir XLSX. Ya está implementado, así que la frase puede ir en presente.
- [x] 🟠 **B4 · Aviso en vivo al activar un examen (WebSocket)** — ✅ 08/10/2026
  - Laravel Reverb (proceso aparte `php artisan reverb:start`, sin terceros). Evento `ExamenActivado` por la cola, canal privado **por alumno** (`alumno.{id}`) autenticado en `POST /api/broadcasting/auth` con el Bearer, tras `activa`.
  - **Una sola regla de quién lo ve:** `Exam::destinatarios()`, compartida con la notificación en la app (matrícula vigente en un grupo destino, mismo centro, cuenta activa). El evento informa, no autoriza: la ventana la sigue aplicando la API.
  - Sin Reverb levantado no se rompe nada. Pendiente: P9 (despliegue) y F21 (frontend).
  - Fuente: `ESTADO_Y_PENDIENTES.md` §2 «Aviso en vivo del examen activado»
- [x] 🟠 **B5 · Examen activado → evento en el calendario del aula** — ✅ 08/10/2026
  - Un evento por aula destino (`Exam::publicarEnCalendario()`), con las fechas de la ventana o la duración del examen, a nombre del docente; no duplica uno ya puesto a mano.
- [x] 🟠 **B6 · Enlaces de apoyo del examen, enlaces vivos y vídeo por edad** — ✅ 08/10/2026
  - `exams.support_resources` (hasta 5 enlaces de vídeo o texto) que el tutor usa al recomendar; el modelo nunca elige la URL. Lo del docente manda sobre lo que proponga la IA y sobre el catálogo.
  - **Antes de entregar un enlace se comprueba que responde** (`EnlaceDisponible`: 404/410, vídeos de YouTube borrados o privados, redirecciones fuera de la lista blanca; sin veredicto = vivo; cacheado).
  - Si el estilo necesita vídeo y no hay uno vivo del docente, uno del catálogo **del grado del alumno** (nunca de otra edad).
  - Pendiente: F22 (frontend).
- [x] **B7 · Menos tokens en el tutor** — ✅ 08/10/2026
  - Prompts recortados (3 párrafos en vez de 4) y topes más bajos: historial 20 → 10, respuesta 600 → 450, práctica 800 → 650 (`.env`).
  - ⚠️ La bajada es estimada: sin créditos de OpenAI no se pudo medir. Los textos pedagógicos quedaron más escuetos: conviene una lectura del profesorado.
- [x] 🟠 **B8 · Autoguardado y entrega automática de intentos vencidos** — ✅ 13/10/2026
  - `PUT`/`GET /exams/{exam}/attempts/{attempt}/draft` guardan el borrador (`exam_attempts.draft_answers`, migración `2026_10_14_000001`). El comando `exams:cerrar-intentos-vencidos` (cada minuto, `routes/console.php`) entrega el último borrador pasado el plazo + `EXAM_AUTO_SUBMIT_DELAY_SECONDS` (120 s), por el mismo camino que la entrega del alumno. Si el alumno envía a la vez, gana su entrega.
  - ⚠️ Necesita el **scheduler**. En producción corre **dentro del Worker** (`CONTAINER_ROLE=worker`, `RUN_SCHEDULER=true`; `DEPLOY_COOLIFY.md` §3), no hace falta una Scheduled Task aparte. En local con `docker compose` el servicio `queue` no lo lleva: para probar la entrega automática hay que lanzar `docker compose exec -d queue php artisan schedule:work`.
  - Tests: `EntregaAutomaticaDeIntentosTest`, `SincronizarEstadoExamenesTest`.
- [x] 🟠 **B9 · Respuesta corta todo o nada y pendientes por examen** — ✅ 13/10/2026
  - `PATCH /student-answers/{id}/review`: correcta = puntos completos, incorrecta = 0; `points_awarded` opcional y, si se manda, debe coincidir (422).
  - `GET /reports/exams/pending-reviews` y `GET /reports/exams/{exam}/pending-reviews`. Tests: `RevisionRespuestaCortaTest`, `StudentAnswersTest`.
- [x] 🟠 **B10 · Topes diarios de IA y análisis del examen guardado** — ✅ 11/10/2026
  - Tutor 5/día por estudiante; personal 30/día; «Redactar con IA» 2 por examen. `GET /ai/tutor/quota`, `GET /ai/staff/quota`. Tabla `exam_analysis_narratives`. Asistente del docente `POST /ai/teacher/chat` y plan `POST /ai/plan`.
  - Tests: `CuotaDiariaDelTutorTest`, `CuotaDiariaDelPersonalTest`, `AnalisisGuardadoTest`.
- [x] 🟡 **B11 · Verificación de la clave del examen** — ✅ 11/10/2026 · `VerificadorDeClave`; ante la duda no dice nada. Columnas `questions.key_check_*`. Test: `VerificacionDeClaveTest`.
- [x] 🟠 **B12 · Todo el correo por Resend** — ✅ 13/10/2026 · sin SMTP (DigitalOcean bloquea 25/465/587). `RESEND_KEY` obligatoria en producción. Test: `MailSoloResendTest`.
- [x] 🟠 **B13 · Imagen sin privilegios y `/up` sin base de datos** — ✅ 21/10/2026 · usuario `app` (uid 10001). Tests: `ImagenDeProduccionTest`, `SaludTest`.
- [x] 🟡 **B14 · No retirar una asignación mientras haya exámenes** — ✅ 19/10/2026 · 409 con `data.retenidas`; el lote es todo o nada.
- [x] 🟡 **B15 · Preguntas y temas que más falló el estudiante** — ✅ 21/10/2026 · `GET /reports/students/{id}/failed-questions`. Test: `PreguntasFalladasPorAlumnoTest`.
- [x] 🟡 **B16 · Recursos de estudio con cualquier enlace http(s)** — ✅ 22/10/2026 · la lista de dominios queda solo para lo que genera la IA.
- [x] 🟠 **B17 · Laboratorio de pruebas de usuario 6.º A** — ✅ 25/11/2026 · `LaboratorioPruebasUsuarioSeeder` (institución `LAB-6A`, no borra nada). Detalle y hoja de claves en `LABORATORIO_PRUEBAS_USUARIO.md`.
- [x] 🔴 **B18 · OpenAPI completa y al día** — ✅ 30/11/2026
  - Cuerpos de petición **tipados** (obligatorio, tipo, límites, valores permitidos) leídos de los `validate()` reales de cada controlador; los `GET` documentan su `?query`.
  - **Ejemplo real de cada respuesta** (200/201, 401, 403, 404, 409, 422…) capturado con `php artisan openapi:capturar` contra una base local, sin dejar datos (cada llamada se revierte), y esquema deducido de él.
  - Resumen en español por endpoint (`resources/openapi/resumenes.php`) y `POST /api/broadcasting/auth` documentado por POST.
  - Tests: `tests/Feature/OpenApi/` (24). Procedimiento para mantenerla: `docs/OPENAPI.md`.

