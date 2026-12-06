# Bitácora · Día 3 · Base de evidencias y aplicación núcleo

**Equipo:** FRIDAY  
**Responsable documentado:** Chaupin Sota Juan  
**Repositorio:** https://github.com/full-stack18/preverix-pmv-friday  
**Fecha de consulta de fuentes oficiales:** 06/12/2026

## A. Prompts

**Herramienta:** ChatGPT Codex (asistencia de implementación; el equipo debe revisar y explicar el resultado).  
### Prompts técnicos utilizados

#### Auditoría estática más reciente — prompt literal

> Actúa como auditor técnico sénior de software, bases de datos y sistemas basados en reglas. Revisa la entrega del Día 3 de PREVERIX frente a sus requisitos y a los archivos del repositorio.
>
> Evalúa el esquema MariaDB, la semilla, la aplicación PHP, la configuración local, el README y la bitácora. Comprueba integridad referencial, fuente obligatoria por afirmación, separación entre título original y traducción, versionado histórico no destructivo, tratamiento explícito de datos DEMO y consulta de Cargo, Persona y Organización en P3.
>
> Contrasta también los criterios V1–V5 documentados con la evidencia registrada. Distingue claramente lo que verificaste leyendo el código de las pruebas manuales que solo están reportadas en la bitácora. No inventes resultados ni afirmes ejecuciones que no hayas realizado.
>
> No edites archivos, no ejecutes SQL, no importes la base, no hagas commits ni publiques cambios. Devuelve una tabla con criterio, resultado (cumple, parcial, no cumple o no comprobado), archivo y evidencia concreta; después enumera los hallazgos que conviene corregir antes de entregar.

#### Trigger y error MariaDB #1442 — prompt literal

> Corrige database/schema.sql para MariaDB 10.11. El trigger trg_afirmacion_validar_version falla con el error #1442 porque consulta la tabla afirmacion durante un INSERT en esa misma tabla.
>
> Elimina únicamente ese trigger. Conserva trg_afirmacion_no_editar_contenido, las claves foráneas, CHECK y la restricción UNIQUE de versiones. La aplicación app/index.php debe seguir validando dentro de la transacción que la versión previa sea histórica, que pertenezca al mismo sujeto y que el número de versión sea consecutivo. No cambies seed.sql ni las nueve tablas. No importes SQL ni ejecutes cambios en la base de datos. Muéstrame el diff antes de terminar.

#### Orden de DROP TABLE — prompt literal

> En database/schema.sql corrige únicamente el orden del bloque DROP TABLE: elimina organizacion antes que fuente, porque organizacion tiene una clave foránea hacia fuente. Mantén las tablas hijas antes de ambas. No modifiques CREATE TABLE, triggers, seed.sql ni otros archivos. No ejecutes SQL. Muéstrame el diff.

#### Afirmación 6 — prompt literal

> En database/seed.sql corrige únicamente la afirmación con id 6, que es la versión 1 de la afirmación sobre DEMO-CAR-003. Déjala con estado_vigencia='histórico' y es_historica=1. Conserva su valor, fuente, estado_evidencia y demás campos. La versión 2 ya apunta a esa fila. No cambies otros datos y no importes SQL. Muéstrame el diff.

#### P3 y Organización — prompt literal

> Revisa la vista P3 de detalle. Al abrir index.php?page=detalle&entity=organizacion&id=1, se muestra DEMO-CAR-001 en vez de la organización. Corrige la vista para que admita organizacion y muestre Minera Las Bambas con sus afirmaciones, fuentes e historial. Mantén Cargo y Persona funcionando. No modifiques schema.sql, seed.sql ni la base de datos. Muéstrame el diff y cómo verificarlo.

#### P2 y V5 — prompts literales

> Compara el Documento 3 del reto con app/index.php, database/schema.sql, database/seed.sql y docs/bitacora-dia3.md. Corrige los hallazgos de la auditoría con cambios mínimos:
> 1. En P2 permite consultar Organización y mostrar simultáneamente una afirmación de Minera Las Bambas con estado “Confirmado por el cliente” y una afirmación “Sugerido por PREVERIX”, con sus fuentes y etiquetas reales. No inventes datos y conserva Cargo y Persona.
> 2. Revisa INV-6 en la base. Amplía la protección existente para impedir que se modifique codigo y el contenido de versiones anteriores, permitiendo únicamente la transición histórica prevista. No reintroduzcas un trigger que consulte afirmacion durante un INSERT.
> 3. Revisa las restricciones DEMO frente al Documento 3. Aplica solo las que este exige y sean compatibles con MariaDB; no uses CHECK entre tablas ni agregues tablas.
> 4. Corrige la bitácora: V5 debe describir el criterio exacto del Documento 3. En V4 distingue el historial V2/V1 que ya venía en la semilla de la corrección adicional que probamos y creó V3.
> No cambies la semilla salvo que un requisito documentado lo haga imprescindible. No importes SQL, no modifiques la base local, no ejecutes pruebas, no hagas commit ni push. Muestra el diff completo y explica cada cambio.

> En app/index.php, cambia el título de P2 “Cargos y personas” por “Directorio de entidades”, para que describa la tabla actual. En docs/bitacora-dia3.md, cambia V5 de pendiente a comprobada y registra exactamente lo observado: P2 sin filtros muestra Minera Las Bambas con AFI-OFF-001, “Confirmado por el cliente” y SRC-OFF-001 oficial; también DEMO-CAR-001 con “Sugerido por PREVERIX” y DEMO-FUE-001 simulada. No cambies archivos SQL ni otros criterios. Muéstrame el diff.

> Actualiza únicamente docs/bitacora-dia3.md para registrar los resultados observados de las pruebas V1–V5: V1 bloqueada en el navegador y rechazada por MariaDB con error #1048; V2 muestra por separado el título original y su traducción; V3 confirma DEMO-CAR-009 sin titular y DEMO-PER-007 sin cargo; V4 creó la V3 actual de DEMO-CAR-003 y conservó V2 y V1 como históricas; V5 contrasta registros DEMO sugeridos por PREVERIX con P3 de Minera Las Bambas y sus tres fuentes oficiales. Indica que P3 ahora admite organizaciones. No cambies código ni archivos SQL. No afirmes verificaciones que no hicimos. Muéstrame el diff antes de terminar.

### Prompt literal de revisión aplicado — ChatGPT Codex

“Audita `database/schema.sql`, `database/seed.sql`, `app/`, `README.md` y esta bitácora frente al Documento 3 del reto PREVERIX. Comprueba el conteo de entidades y mínimos, los siete estados y tres vigencias, los códigos DEMO, la obligatoriedad de fuente, el versionado, la ausencia de correo/teléfono y la instalación reproducible. No declares pruebas en XAMPP ejecutadas si no se han ejecutado. Devuelve los incumplimientos concretos.” Resultado de revisión estática: 9 tablas; 6 fuentes (3 oficiales/3 DEMO); 10 cargos; 8 personas; 8 vínculos; 9 celdas; 6 acciones; 30 filas de afirmación; 7 estados y 3 vigencias presentes; sin columnas de correo o teléfono en `schema.sql`.

### Mensaje de apertura literal

“procedamos a hacer esto de la manera mas correcta posible para sacar 20, este es el link del repositorio de mi trabajo actual[https://github.com/full-stack18/preverix-pmv-friday.git](https://github.com/full-stack18/preverix-pmv-friday.git)”

## B. Tres explicaciones de código

1. **`database/schema.sql` — fuente obligatoria.** `afirmacion.fuente_id` es `NOT NULL` y tiene una clave foránea a `fuente`. La base rechaza una afirmación sin fuente aunque se intente guardar por fuera del formulario (INV-1).
2. **`database/schema.sql` — versión inmutable.** El trigger `trg_afirmacion_no_editar_contenido` impide editar el contenido de una afirmación. Solo permite marcar la versión anterior como histórica y asignarle vigencia `histórico`; la siguiente versión se inserta con número consecutivo y referencia a la anterior (INV-6).
3. **`app/index.php` — consultas preparadas.** Los formularios validan entradas y el código utiliza `PDO::prepare()`/`execute()` para guardar datos; los valores escritos por el usuario no se concatenan a las consultas. Las columnas dinámicas se eligen desde una lista fija permitida.

## C. Estado de tareas

**Hechas en el alcance del Día 3:**

- Se añadieron nueve tablas: organización, fuente, cargo, persona, vínculo, afirmación, celda de matriz, expediente y acción.
- Se añadieron seis fuentes semilla: tres oficiales y tres simuladas; 10 cargos, 8 personas simuladas, 8 vínculos, 30 versiones de afirmación (29 afirmaciones iniciales más una corrección), una ficha, nueve celdas de matriz y seis acciones pendientes.
- Se implementaron las pantallas P1–P4 y la configuración de ejemplo sin contraseña real.
- Se actualizó el README con importación, configuración y ruta local.
- Se documentan los resultados reportados de V1–V4 y la comprobación observada de V5 en P2 (sección F).
- P3 admite la entidad Organización y muestra el detalle de Minera Las Bambas con sus afirmaciones y fuentes.

**Pendientes antes de dar la entrega por cerrada:**

- [x] Validar los archivos finales `schema.sql` y `seed.sql` en la base separada `preverix_pmv_validacion`.
- Grabar la aplicación en funcionamiento.
- Publicar en Padlet un único video de hasta 3 minutos antes de la hora indicada por la docente.
- Confirmar el último commit y que `app/config.php` no se incluya en Git.

**Descartadas para esta entrega:**

- Implementar las 12 entidades y los módulos de IA del diseño amplio del Día 2: el Día 3 limita el núcleo a 9 entidades y prohíbe incorporar IA al producto hoy. El alcance completo queda pendiente para sus días correspondientes.
- Registrar personas reales, cargos confirmados no respaldados o datos de contacto: no se incorporaron para evitar inventar hechos o introducir datos personales.

## D. Enmiendas al diseño

| Qué decía el diseño previo | Qué se implementó para el Día 3 | Motivo |
|---|---|---|
| El diseño del Día 2 enumeraba 12 entidades e incluía Sede, Autoridad y Atestación de usuario. | El esquema de esta entrega implementa las 9 entidades que enumera la guía del Día 3: Organización, Fuente, Cargo, Persona, Vínculo, Afirmación, Celda de matriz, Expediente y Acción. | La guía y la rúbrica del Día 3 fijan nueve entidades y no piden las otras tres en esta aplicación núcleo. No se borran del diseño general; se difieren. |
| El diseño previo guardaba seis estados de evidencia pública y mantenía “Validado por el usuario” en una tabla separada. | Para satisfacer la sección 3.1 y la rúbrica del Día 3, `estado_evidencia` usa exactamente siete etiquetas enumeradas, incluida “Validado por el usuario”; la afirmación sigue requiriendo fuente en todos los casos. | La guía del Día 3 pide que el campo ENUM/CHECK acepte exactamente siete valores y que la semilla cubra siete estados. Esta decisión es específica de la entrega D3. La etiqueta no convierte datos simulados en evidencia pública ni sustituye la fuente. |
| La especificación previa contemplaba matrices ampliadas. | La semilla incluye las nueve celdas de la matriz F del D0: Compras de bienes, Procura de proyectos y Contratos por Gerencia, Jefatura/Superintendencia y Profesional. | Coincide con el caso concreto evaluado en Día 3. |
| Los alias debían reflejar ES/EN, pero las tres páginas seleccionadas están en español. | Se conserva “Las Bambas” como nombre propio sin traducir en ambos alias; no se crea una traducción inventada. | El nombre de marca permanece igual y se evita atribuir una traducción no observada. |

## E. Fuentes oficiales

Las páginas se consultaron el **6 de diciembre de 2026**. Cuando la fuente no publica una fecha de vigencia del dato, `fecha_dato` se guarda como `NULL`; la fecha de consulta se conserva aparte.

| Fuente oficial | Enlace | Fecha de consulta | Dato usado |
|---|---|---|---|
| Política de Privacidad – Las Bambas | https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad | 06/12/2026 | Identifica a Minera Las Bambas S.A.; la página indica última modificación 20/12/2023. |
| Nuestra Operación – Las Bambas | https://www.lasbambas.com/seccion-acerca-de-las-bambas-nuestra-operacion | 06/12/2026 | Nombre de la operación “Las Bambas” y descripción institucional de la operación. No indica fecha del dato en la página consultada. |
| Registro para Proveedores – Las Bambas | https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores | 06/12/2026 | Existencia del canal oficial de registro para proveedores bajo el dominio `lasbambas.com`. No indica fecha del dato en la página consultada. |

## F. Resultados reportados y estado de verificación de V1–V5

1. **V1 — Fuente obligatoria:** el navegador bloqueó el envío del formulario sin fuente. Un intento directo de inserción fue rechazado por MariaDB con el error **#1048**.
2. **V2 — Título y traducción:** P3 muestra por separado el título original y su traducción.
3. **V3 — Registros sin vínculo:** se confirmó `DEMO-CAR-009` sin titular y `DEMO-PER-007` sin cargo.
4. **V4 — Historial de versiones:** la semilla incluye la versión 2 actual y la versión 1 histórica de `DEMO-CAR-003`. Como corrección adicional probada desde P4, se reportó la creación de la versión 3, conservando las versiones 2 y 1 en el historial.
5. **V5 — Comparación visual en P2:** comprobada sin filtros. Se muestra Minera Las Bambas con `AFI-OFF-001`, estado “Confirmado por el cliente” y fuente `SRC-OFF-001` oficial; también `DEMO-CAR-001` con estado “Sugerido por PREVERIX” y fuente `DEMO-FUE-001` simulada.

### Validación de los SQL finales

La importación en la base separada `preverix_pmv_validacion` registró 23 consultas de `schema.sql` y 14 de `seed.sql`. Los conteos observados fueron: fuente 6, organización 1, cargo 10, persona 8, vínculo 8, afirmación 30, celda_matriz 9, acción 6 y expediente 1. Se observaron cinco restricciones `CHECK` y el trigger `trg_afirmacion_no_editar_contenido`.

La inserción sin fuente fue rechazada con **#1048**. El cambio incoherente de fuente simulada fue rechazado por `chk_fuente_codigo_demo` con **#4025**. La modificación del código de `DEMO-AFI-004` fue rechazada por INV-6 con **#1644**. La consulta posterior confirmó que conserva el código `DEMO-AFI-004` y el id 4.

Estas comprobaciones se realizaron en `preverix_pmv_validacion` y no alteraron `preverix_pmv`.

**Cuidado para la demostración:** V1 por INSERT directo debe hacerse en una transacción de prueba o con un ID ficticio para no alterar la semilla. La aplicación no debe mostrar cargos ni personas DEMO como hechos de Las Bambas.
