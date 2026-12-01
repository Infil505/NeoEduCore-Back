# Documentación de la API (OpenAPI) — cómo verla

La API se documenta con **OpenAPI 3.0**. El documento **se genera desde las rutas reales** (`php artisan openapi:generate`),
así que no se desincroniza al añadir o quitar endpoints. Al 30/11/2026: **152 endpoints en 22 módulos**.

> **La API no sirve su documentación por HTTP** (decisión del 10/10/2026): no hay `/api/documentation`, `/docs` ni Swagger UI
> dentro de la aplicación, y `DocumentacionNoExpuestaTest` lo vigila. El documento es un **archivo** y se mira con un visor
> aparte. Este archivo explica los tres caminos.

## Camino 1 — Visor incluido en el repositorio (el más rápido)

No necesita PHP, base de datos ni la API en marcha. Solo Python (o cualquier servidor de archivos) e internet, porque el
visor carga Swagger UI desde cdnjs.

```bash
cd NeoEduCore
python -m http.server 8200 --bind 127.0.0.1 -d docs/openapi
```

Abrir **http://127.0.0.1:8200**. Ahí están `docs/openapi/index.html` (visor) y `docs/openapi/api-docs.json` (el documento).

> No abras `index.html` con doble clic (`file://`): el navegador bloquea la lectura de `api-docs.json`. Hace falta servirlo
> como en el comando de arriba. Alternativas equivalentes: `npx serve docs/openapi`, o `php -S 127.0.0.1:8200 -t docs/openapi`.

El `api-docs.json` del repositorio es una **foto** de la fecha indicada arriba. Para que refleje el código actual, regenerarlo
(Camino 2, con `--path`).

## Camino 2 — Regenerar el documento

Requiere el backend instalado (`composer install`, ver [`GUIA_INSTALACION.md`](GUIA_INSTALACION.md)). El generador **solo lee las
rutas**: no consulta la base de datos.

```bash
php artisan openapi:generate                                   # → storage/api-docs/api-docs.json
php artisan openapi:generate --path=docs/openapi/api-docs.json # → junto al visor (Camino 1)
```

Debe terminar con `OK: N endpoints documentados en 22 módulos.` Si cambia N, actualizar la cifra en `ESTADO_Y_PENDIENTES.md`.

## Camino 3 — Importar en otra herramienta

El mismo archivo sirve para cualquier herramienta que lea OpenAPI 3: **Swagger Editor** (editor.swagger.io → *File → Import file*),
**Postman** o **Insomnia** (*Import* → `api-docs.json`), o un generador de clientes. Para Postman ya existe además una colección
lista (`postman/`, ver `postman/README.md`).

## La documentación NO se publica

La OpenAPI es de uso interno y **no debe quedar pública**: ni la API la sirve, ni se despliega como sitio aparte en Coolify ni en
ningún otro hosting. Se abre **en local** (Camino 1) y, para presentarla, se proyecta desde la máquina de quien presenta. Por eso
`DEPLOY_COOLIFY.md` no tiene ningún recurso para ella y `/api/documentation` debe seguir dando 404 en producción.

## Ver toda la información de cada endpoint («Desplegar todo»)

Al abrir el visor, cada endpoint aparece colapsado (solo método, ruta y resumen). La barra superior tiene dos botones:

| Botón | Qué hace |
|---|---|
| **Desplegar todo** | Abre **todos** los endpoints a la vez: parámetros, cuerpo de la petición con sus campos y ejemplo, y cada respuesta con su ejemplo |
| **Contraer todo** | Vuelve a la lista de endpoints |

Además hay un cuadro de **búsqueda** (filtra por nombre o ruta) y un contador de endpoints. El token pegado en *Authorize* se conserva
al cambiar de vista. Con 152 endpoints, «Desplegar todo» tarda un par de segundos y la página queda larga: para una presentación es
más cómodo filtrar por módulo y desplegar solo ese.

## Probar endpoints desde el visor («Try it out»)

El documento declara el servidor `http://127.0.0.1:8000` y el esquema de seguridad `sanctum` (token Bearer). Para probar:

1. Levantar el backend (`php artisan serve` → puerto 8000; con Docker el puerto es 8100, ver `GUIA_INSTALACION.md`; si es otro, elegir el servidor en el visor o editar `servers` del JSON).
2. En el visor, `POST /api/auth/login` → *Try it out* con un usuario válido (en el aula de taller: `direccion@nuevaesperanza.ed.cr` / `Taller2026`).
3. Copiar el `token` de la respuesta, pulsar **Authorize** (arriba a la derecha) y pegarlo.
4. Ya se pueden ejecutar los endpoints protegidos.

Si el navegador muestra error de red/CORS, el origen del visor (`http://127.0.0.1:8200`) no está en `FRONTEND_URL` del backend:
añadirlo (`FRONTEND_URL=http://localhost:5173,http://127.0.0.1:8200`) y reiniciar la API.

> ⚠️ Probar siempre contra una base **local**, nunca contra producción: los endpoints escriben datos.

## Qué contiene el documento

Agrupado en 22 módulos (autenticación, usuarios, instituciones, grupos, exámenes, intentos, respuestas, reportes, IA/tutor,
notificaciones, calendario, recursos…). De cada endpoint:

| Dato | De dónde sale |
|---|---|
| Método, ruta, parámetros de ruta | Las rutas reales (`route:list`) |
| Resumen en español | `resources/openapi/resumenes.php` (uno por ruta; un test falla si falta alguna) |
| Rol que puede usarlo, si exige token, límite de peticiones | Los middleware reales de la ruta |
| **Campos del cuerpo de la petición**: tipo, obligatorio, mínimo/máximo, valores permitidos, formato | Las reglas `validate([...])` **reales** del controlador (`EsquemaDeValidacion`) |
| Campos de la *query* de los `GET` (p. ej. `?limit=`) | Esas mismas reglas, como parámetros `query` |
| **Ejemplo de petición** | La petición que funcionó al capturar |
| **Ejemplo y esquema de cada respuesta** (200/201, 401, 403, 404, 409, 422…) | La respuesta **real** del endpoint, capturada ejecutándolo (`openapi:capturar`); el esquema se deduce de ese ejemplo (`EsquemaDeEjemplo`) |

Cada respuesta correcta indica con qué rol se obtuvo el ejemplo (`Ejemplo obtenido con el rol …`). Los `DELETE` devuelven
**204 sin cuerpo**, y las descargas (CSV, XLSX) se documentan con su tipo de contenido.

Lo que **no** hay: un esquema «de diseño» de cada recurso. El esquema de una respuesta describe la forma que el servidor
devolvió en el ejemplo; un campo que vino `null` figura como «admite null» sin tipo. Los ejemplos de IA salen de un OpenAI
**simulado** (el texto es de muestra; la forma de la respuesta es la real).

La referencia narrativa (reglas por rol, límites, recetas) está en [`ESTADO_Y_PENDIENTES.md`](ESTADO_Y_PENDIENTES.md) §6.

## Mantener el documento al día

Hay dos pasos, y el segundo ya los usa el primero:

```bash
# 1) Capturar las respuestas reales (solo cuando cambia lo que devuelve la API)
php artisan db:seed --class=TallerAulaSeeder --force      # base LOCAL con datos
php artisan openapi:capturar                              # → resources/openapi/respuestas.json

# 2) Generar el documento (cada vez; no toca la base)
php artisan openapi:generate --path=docs/openapi/api-docs.json
```

Reglas del procedimiento:

- **`openapi:capturar` ejecuta todos los endpoints.** Se niega a correr si `DB_HOST` no es local (`localhost`, `127.0.0.1`, `db`)
  o si `APP_ENV=production`. Cada llamada va dentro de una transacción que **se revierte**: no deja datos. Aun así, apúntalo
  siempre a una base local desechable.
- Al **añadir un endpoint**: añade su línea en `resources/openapi/resumenes.php` y, si depende de estado (un examen en borrador,
  un intento abierto…), su «escenario» en `App\Support\OpenApi\CapturaDeRespuestas::escenario()`; vuelve a capturar y a generar.
- Al **cambiar una regla de validación o lo que devuelve un controlador**: vuelve a generar (y a capturar si cambió la respuesta).
- `DocumentoOpenApiTest` comprueba que el documento coincide con las rutas, que todo tiene resumen y cuerpo tipado, que las
  respuestas 2xx traen ejemplo y que nada filtra rutas de archivo, trazas, hashes ni tokens.
- De una respuesta 5xx **no se guarda el cuerpo** (con `APP_DEBUG` traería rutas del servidor); un endpoint que falle al
  capturarse aparece en el aviso del comando como «sin respuesta 2xx».

## Problemas frecuentes

| Síntoma | Causa y solución |
|---|---|
| El visor queda en blanco o dice «Failed to load API definition» | Se abrió con `file://`; servirlo con el comando del Camino 1 |
| Falta el estilo / la página sale sin formato | Sin internet: el visor descarga Swagger UI de cdnjs |
| `api-docs.json` no existe | Generarlo (Camino 2) |
| «Try it out» da error de red o CORS | Falta el origen en `FRONTEND_URL` o la API no está levantada |
| `/api/documentation` da 404 | Es lo esperado: la API no sirve la documentación |
