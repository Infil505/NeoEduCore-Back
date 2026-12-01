# Laboratorio de pruebas de usuario — 6.º A (Objetivo específico 6)

Aula de laboratorio del *Protocolo de pruebas de usuario* (§3). La siembra `LaboratorioPruebasUsuarioSeeder` crea
una institución aparte (`LAB-6A`) y **no borra nada** de lo existente.

```bash
php artisan db:seed --class=LaboratorioPruebasUsuarioSeeder --force
```

Si `LAB-6A` ya existe, no vuelve a sembrar. Para repetirla hay que borrar esa institución primero (el protocolo pide
borrarla de todos modos al terminar la revisión).

**Contraseña de todas las cuentas: `Laboratorio2026`** (activas, sin cambio de clave obligatorio).

## Cuentas

| Rol | Correo | Materia en 6.º A |
|---|---|---|
| Docente 1 | `docente.espanol@laboratorio.ed.cr` | Español |
| Docente 2 | `docente.sociales@laboratorio.ed.cr` | Estudios Sociales |

Cada docente solo ve el examen de su materia: lo que califica uno no cambia lo que ve el otro (protocolo §3.1).
Con solo 2 docentes, cada examen lo revisa uno; si se suman los otros dos, basta crear sus cuentas y asignarlas.

## Estudiantes (10, todos `@laboratorio.ed.cr`)

| # | Estudiante | Correo | Estilo | Perfil |
|---|---|---|---|---|
| 1 | Valentina Araya Mora | `valentina.araya` | visual | Alto |
| 2 | Mateo Chacón Brenes | `mateo.chacon` | auditivo | Alto |
| 3 | Sofía Quesada Leiva | `sofia.quesada` | lector | Alto |
| 4 | Emmanuel Salazar Rojas | `emmanuel.salazar` | visual | Medio |
| 5 | Daniela Cordero Víquez | `daniela.cordero` | lector | Medio |
| 6 | Josué Alfaro Camacho | `josue.alfaro` | auditivo | Medio |
| 7 | Camila Barrantes Solís | `camila.barrantes` | visual | Medio |
| 8 | Kevin Murillo Badilla | `kevin.murillo` | auditivo | Bajo |
| 9 | Fiorella Jiménez Ugalde | `fiorella.jimenez` | lector | Bajo |
| 10 | Anthony Mena Calderón | `anthony.mena` | visual | Bajo |

Los 3 estilos del sistema están repartidos (visual 4, auditivo 3, lector 3). Todos presentaron los dos exámenes.

## Exámenes

«Prueba diagnóstica de Español — Sexto grado» y «Prueba diagnóstica de Estudios Sociales — Sexto grado»: 23 preguntas,
26 puntos, estado `active`, 1 intento, dirigidos a 6.º A. Preguntas 1–20 originales de los PDF; 21–23 las sugeridas
por el protocolo. Cada pregunta lleva su tema.

| Examen | Opción múltiple | V/F | Corta | Desarrollo |
|---|---|---|---|---|
| Español | 14 | 6 | 2 | 1 |
| Estudios Sociales | 20 | 0 | 2 | 1 |

## Hoja de claves (nota automática esperada)

Puntos automáticos sobre 22 (20 originales + 2 cortas). La pregunta 23 (4 pts) **no se califica sola**: queda
`needs_review` y el intento en `pending` hasta que el docente la califique (tarea 5). El sistema muestra el intento
sobre 26.

Una respuesta corta que no coincide con la esperada (tras normalizar mayúsculas, tildes y signos) queda también
`needs_review` con 0 puntos, como en el sistema real. Se marca ⚠ donde pasa.

### Español

| # | Perfil | Preguntas falladas (1–20) | Corta 21 / 22 | Auto | Nota de desarrollo orientativa (0–4) |
|---|---|---|---|---|---|
| 1 | Alto | ninguna | «heredia» ✓ / «Onomatopeya» ✓ | **22** | 4 |
| 2 | Alto | 8 | «Heredia» ✓ / «onomatopeya» ✓ | **21** | 4 |
| 3 | Alto | 5, 12, 19 | «Heredia» ✓ / «Onomatopeya.» ✓ | **19** | 4 |
| 4 | Medio | 1, 3, 5, 7, 9, 11 | «Heredia» ✓ / «Hipérbole» ✗⚠ | **15** | 3 |
| 5 | Medio | 2, 4, 6, 8, 10, 12, 13, 15 | «Cartago» ✗⚠ / «Onomatopeya» ✓ | **13** | 2 |
| 6 | Medio | 3, 9, 14–20 | «Heredia» ✓ / «Onomatopeyas» ✗⚠ | **12** | 3 |
| 7 | Medio | 1, 4, 7, 17, 19 | «Heredia» ✓ / «onomatopeya» ✓ | **17** | 2 |
| 8 | Bajo | 1–6, 9–11, 15, 18 | «Puntarenas» ✗⚠ / «Metáfora» ✗⚠ | **9** | 0 |
| 9 | Bajo | 1–11, 14, 19 | en blanco / «Símil» ✗⚠ | **7** | 1 |
| 10 | Bajo | 1–13, 16, 20 | «prima» ✗⚠ / en blanco | **5** | 0 |

Temas débiles: 4 y 5 → figuras literarias e idea principal; 6 → actitudes y valores y sustantivos; 7 → figuras
literarias y sustantivos; 8 a 10 → figuras literarias e idea principal.

### Estudios Sociales

| # | Perfil | Preguntas falladas (1–20) | Corta 21 / 22 | Auto | Nota de desarrollo orientativa (0–4) |
|---|---|---|---|---|---|
| 1 | Alto | 4 | «7» ✓ / «Alajuela» ✓ | **21** | 4 |
| 2 | Alto | ninguna | «7» ✓ / «Alajuela» ✓ | **22** | 4 |
| 3 | Alto | 9, 18 | «7» ✓ / «alajuela» ✓ | **20** | 4 |
| 4 | Medio | 6, 8, 9, 12, 13, 14 | «7» ✓ / «Guanacaste» ✗⚠ | **15** | 3 |
| 5 | Medio | 2, 7, 8, 10, 11, 13, 15, 16 | «8» ✗⚠ / «Alajuela» ✓ | **13** | 2 |
| 6 | Medio | 1–5, 10, 17–19 | «7» ✓ / «Alajuela» ✓ | **13** | 3 |
| 7 | Medio | 6, 9, 12, 14, 16 | «7» ✓ / «Heredia» ✗⚠ | **16** | 1 |
| 8 | Bajo | 2, 6–14, 18 | «6» ✗⚠ / «Guanacaste» ✗⚠ | **9** | 0 |
| 9 | Bajo | 3, 6–16, 19 | en blanco / «Cartago» ✗⚠ | **7** | 0 |
| 10 | Bajo | 1, 4, 6–17, 20 | «5» ✗⚠ / en blanco | **5** | 1 |

Temas débiles: 4, 5 y 7 → Independencia/Pacto/Anexión y Campaña Nacional; 6 → geografía y reformas de 1940;
8 a 10 → Independencia y Campaña Nacional.

### Perfiles frente al protocolo (sobre los 22 puntos automáticos)

| Perfil | Rango esperado | Español | Sociales |
|---|---|---|---|
| Alto | 80–100 % | 86–100 % | 91–100 % |
| Medio | 50–79 % | 55–77 % | 59–73 % |
| Bajo | < 50 % | 23–41 % | 23–41 % |

La nota de desarrollo es **orientativa** (rúbrica del protocolo: 2 pts responde lo pedido, 1 pt idea complementaria
o ejemplo, 1 pt con sus palabras y oraciones completas). Sirve para comparar lo que ponga cada docente; no se
guarda en la base.

## Lo que se dejó sin sembrar a propósito

- **Recomendaciones de IA:** `ai_recommendations_status` queda en `null`. Se generan al abrir los resultados de
  cada intento, con el worker corriendo (`php artisan queue:work`) y `OPENAI_API_KEY`. Así se puede verificar
  cuáles se generaron con IA y cuáles cayeron en el respaldo de plantilla (revisión previa, protocolo §3.6).
- **Notas de desarrollo y cortas por revisar:** las califica el docente en la sesión.
- **Admin de la institución y calendario:** el protocolo no los usa.

## Pendiente antes de la sesión

- [ ] Sembrar y comprobar que cada docente ve solo su examen y los 10 estudiantes.
- [ ] Comprobar que la respuesta corta acepta «heredia» y «Onomatopeya.» (ya están en el guion: deben salir ✓);
      si no, anotarlo como hallazgo.
- [ ] Abrir los resultados de los 20 intentos para encolar las recomendaciones y revisar cuál quedó con IA.
- [ ] Al terminar la revisión del informe, borrar la institución `LAB-6A`.

## Registro de ajustes posteriores

- **25/11/2026 — sembrada en la base remota** (la del `.env`), con `LaboratorioPruebasUsuarioSeeder`. Contraseña y cuentas, tal como están arriba.
- **Cierre de los exámenes:** los dos exámenes cierran el **4/12/2026 a las 23:59 (hora de Costa Rica)**; en la base (UTC) es `2026-12-05 05:59:59`. Se ajustó con un `UPDATE` directo, **sin resembrar**.
- **Intentos ya resueltos:** los 20 intentos (10 estudiantes × 2 exámenes) están entregados. La pregunta 23 y las cortas sin coincidencia quedan `needs_review` a propósito; con la regla de «todo o nada» el docente las califica como correctas (puntos completos) o incorrectas (0).
- **Recomendaciones de IA:** sin generar a propósito; se crean al abrir los resultados, con el worker corriendo y `OPENAI_API_KEY`.
- **Para repetir la siembra:** hay que borrar antes la institución `LAB-6A`; el seeder se niega a correr si existe. El protocolo pide borrarla al terminar la revisión del informe.
- La lista «Pendiente antes de la sesión» de arriba se conserva como guion de verificación de cada sesión.
