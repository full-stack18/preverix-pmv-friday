# Bitácora · Día 3 · Base de evidencias y aplicación núcleo

**Equipo:** FRIDAY  
**Responsable documentado:** Chaupin Sota Juan  
**Repositorio:** https://github.com/full-stack18/preverix-pmv-friday  
**Fecha de consulta de fuentes oficiales:** 06/12/2026

## A. Prompts

**Herramienta:** ChatGPT Codex (asistencia de implementación; el equipo debe revisar y explicar el resultado).  
**Prompt literal recibido para el trabajo:** “procedamos a hacer esto de la manera mas correcta posible para sacar 20, este es el link del repositorio de mi trabajo actual[https://github.com/full-stack18/preverix-pmv-friday.git](https://github.com/full-stack18/preverix-pmv-friday.git)”

**Criterios técnicos aplicados desde la guía del Día 3:** 9 entidades del alcance de esta entrega; restricciones de base de datos para INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8; PDO y sentencias preparadas; configuración local no versionada; cuatro pantallas; y datos ficticios con prefijo `DEMO-`. Los valores de estados y la correspondencia del modelo se documentan en la enmienda de la sección D.

**Prompt literal de revisión aplicado — ChatGPT Codex:** “Audita `database/schema.sql`, `database/seed.sql`, `app/`, `README.md` y esta bitácora frente al Documento 3 del reto PREVERIX. Comprueba el conteo de entidades y mínimos, los siete estados y tres vigencias, los códigos DEMO, la obligatoriedad de fuente, el versionado, la ausencia de correo/teléfono y la instalación reproducible. No declares pruebas en XAMPP ejecutadas si no se han ejecutado. Devuelve los incumplimientos concretos.” Resultado de revisión estática: 9 tablas; 6 fuentes (3 oficiales/3 DEMO); 10 cargos; 8 personas; 8 vínculos; 9 celdas; 6 acciones; 30 filas de afirmación; 7 estados y 3 vigencias presentes; sin columnas de correo o teléfono en `schema.sql`.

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

**Pendientes antes de dar la entrega por cerrada:**

- Importar los dos SQL en XAMPP local y comprobar los conteos.
- Ejecutar las pruebas V1–V5 y grabar la aplicación en funcionamiento.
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

## Guion de las cinco pruebas para el video

1. **V1:** En P4 deja fuente vacía y trata de guardar; el navegador y la aplicación lo bloquean. En phpMyAdmin intenta `INSERT INTO afirmacion (codigo,cargo_id,fuente_id,atributo,valor,fragmento_literal,estado_evidencia,estado_vigencia) VALUES ('DEMO-TEST-INV1',1,NULL,'Prueba','Prueba','Prueba','Sugerido por PREVERIX','vigencia pendiente');`; la base debe devolver error por `fuente_id NOT NULL`. No guarda ninguna fila.
2. **V2:** Abre en P3 el cargo `DEMO-CAR-002` o `DEMO-CAR-005`; señala título original en inglés y traducción en renglones distintos.
3. **V3:** En P2 elige tipo “Cargo” y filtra “Contratos / Profesional” para mostrar `DEMO-CAR-009` sin titular. Luego cambia tipo a “Persona”, limpia familia/nivel y muestra `DEMO-PER-007` sin cargo.
4. **V4:** En P4 corrige la afirmación `Título de cargo (DEMO)` del registro `DEMO-CAR-003`. Guarda la nueva versión y en P3 enseña v2 como actual y v1 como histórica.
5. **V5:** En P2 filtra/elige `Sugerido por PREVERIX` y contrástalo con una afirmación de organización respaldada por fuente oficial; señala el estilo distinto y la etiqueta `Simulado` de los registros `DEMO-`.

**Cuidado para la demostración:** V1 por INSERT directo debe hacerse en una transacción de prueba o con un ID ficticio para no alterar la semilla. La aplicación no debe mostrar cargos ni personas DEMO como hechos de Las Bambas.
