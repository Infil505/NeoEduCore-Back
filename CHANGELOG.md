# Changelog — NeoEduCore (backend)

Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y [SemVer](https://semver.org/lang/es/).
Generado a partir del historial de git (rama `Joseph`). Cada versión es un tag anotado `vX.Y.Z`.

## [Sin publicar] → 1.0.0
### Cambiado
- Ajustes de comportamiento y documentación requerida para presentar ante CTFG (2026-12-01).

## [0.9.0] - 2026-11-25
- Ajustes de laboratorio a petición de usuarios.

## [0.8.0] - 2026-10-22
- Cambios pedidos para finalización (casos 29), ajustes por eliminación de materias de un profesor, ajustes del worker.

## [0.7.0] - 2026-10-13
- Workers con mejor desempeño, separación de instancias, Docker/Redis/Coolify.
- Documentación de pruebas de stress, optimización de carga masiva, casos 26–29.

## [0.6.0] - 2026-10-08
- Revisión de roles, recursos y eventos por aula; corrección de 12 hallazgos de seguridad.
- Exámenes con intentos (409 al borrar preguntas o cambiar puntos/opciones), websocket, mejoras del tutor IA.
- Casos 20–25.

## [0.5.1] - 2026-09-15
- Ajustes de seguridad.

## [0.5.0] - 2026-08-11
- Generación de OpenAPI y de PDF, acceso por roles, recomendaciones de estrategias para docentes.
- Correo de activación/recuperación de password, límites por IP en proxies de confianza, namespaces para producción.
- Documentación y diagramas para el documento general.

## [0.4.0] - 2026-06-30
- Permisos, correos asíncronos, fixes de BD y preparación de despliegue.
- Caso 15: eliminación segura de usuarios y recursos asociados, endpoints de resumen/dashboard.

## [0.3.0] - 2026-04-29
- Corrección de bugs B1–B15 (filtros, enums, N+1, comparaciones de bigserial, snapshot de respuesta correcta, etc.).
- Ajustes de seguridad, optimización por cargas masivas, pruebas k6, tests de integración.

## [0.2.0] - 2026-02-27
- Modelos, auth, separación de capas, seeders, documentación Swagger y pruebas unitarias.

## [0.1.0] - 2025-09-22
- Rutas iniciales, usuarios con validaciones, reset de password.
