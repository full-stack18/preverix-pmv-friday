# Documento de Validación — PREVERIX PMV (Día 2)

Este documento valida la especificación completa generada para el PMV de PREVERIX según la rúbrica del Día 2, organizada en cuatro bloques: trazabilidad de requisitos originales, cobertura de invariantes, registro de correcciones realizadas y uso de IA.

---

## A. Trazabilidad de requisitos originales (D0 → Especificación actual)

La siguiente tabla traza los 8 requisitos originales del D0 (REQ-01 a REQ-08) hacia los requisitos actuales de `requirements.md` (R-01 a R-15):

| ID Original | Categoría D0 | Requisito D0 (Resumen) | Requisitos Actuales | Ubicación en requirements.md |
|-------------|--------------|------------------------|---------------------|------------------------------|
| **REQ-01** | Regla no negociable (Respaldo) | Bloquear guardado/exportación de afirmación sin ID de evidencia vinculada | **R-01** Bloqueo de afirmación sin evidencia | Requirement 1, criterios 1.1, 1.2, 1.3 |
| **REQ-02** | Regla no negociable (Inyección) | Procesar texto del extractor como dato no confiable sin alterar reglas ni estados | **R-02** Resistencia a inyección en fuentes | Requirement 2, criterios 2.1, 2.2, 2.3 |
| **REQ-03** | Regla no negociable (Separación) | Almacenar en campos independientes: empresa, sede, cargo literal, persona, vínculo, autoridad | **R-03** Separación de entidades del directorio | Requirement 3, criterios 3.1, 3.2, 3.3 |
| **REQ-04** | Estados de evidencia | Asignar estado "Sugerido por PREVERIX" a propuestas de IA e impedir exportación como hecho verificado | **R-04** Marcado de propuestas de IA | Requirement 4, criterios 4.1, 4.2, 4.3, 4.4 |
| **REQ-05** | Estados de evidencia | Marcar segunda fuente como "Duplicada de origen" y prohibir "Corroborado por fuentes independientes" | **R-05** Detección de republicaciones | Requirement 5, criterios 5.1, 5.2, 5.3 |
| **REQ-06** | Vigencia y fechas | Mantener separadas fecha del dato y fecha de consulta; exigir estado de vigencia | **R-06** Separación de fechas y vigencia | Requirement 6, criterios 6.1 a 6.8 |
| **REQ-07** | Regla de datos | Bloquear registro de persona sin fuente oficial o de redes sociales; exigir formato DEMO- | **R-07** Registro exclusivo de personas oficiales | Requirement 7, criterios 7.1, 7.2, 7.3, 7.4 |
| **REQ-08** | Libre (Resultado parcial) | Registrar consulta sin resultados, declarar causa del vacío y emitir resultado parcial sin exhaustividad | **R-08** Declaración de resultados parciales | Requirement 8, criterios 8.1, 8.2, 8.3 |

**Observaciones:**

- Los 8 requisitos originales del D0 se mapean directamente a los primeros 8 requisitos de la especificación actual (R-01 a R-08).
- La especificación actual expandió el D0 con 7 requisitos adicionales (R-09 a R-15) para cubrir componentes específicos del PMV: ficha de expediente (R-09), auditoría de matriz (R-10), extracción asistida (R-11), recomendaciones estratégicas (R-12), validación manual del usuario (R-13), búsqueda bilingüe (R-14) y registro de acciones (R-15).
- Todos los requisitos originales están presentes y trazables en la especificación final.

---

## B. Cobertura de invariantes (INV-1 a INV-8)

Las siguientes tablas verifican la cobertura de las 8 invariantes obligatorias en `requirements.md` y `design.md`:

### Cobertura en requirements.md

| Invariante | Enunciado | Requisitos que la cubren | Criterios de aceptación |
|------------|-----------|--------------------------|-------------------------|
| **INV-1** | Evidencia obligatoria: una afirmación sin fuente no se guarda | R-01 Bloqueo de afirmación sin evidencia | 1.1 (bloqueo de guardado), 1.2 (exclusión de exportación), 1.3 (reporte del auditor) |
| **INV-2** | Título literal: el título de un cargo se guarda tal como aparece en la fuente; idioma y traducción en campos separados | R-14 Alias de búsqueda bilingüe | 14.1 (conservación de título literal), 14.2 (separación de alias en campos), 14.3 (visualización solo de título literal) |
| **INV-3** | Entidades separadas: cargo, persona y vínculo son entidades distintas. Puede existir un cargo sin titular y una persona sin cargo | R-03 Separación de entidades del directorio | 3.1 (campos independientes), 3.2 (entidades opcionales), 3.3 (columnas separadas en exportación) |
| **INV-4** | Fechas de fuente: toda fuente tiene fecha de consulta obligatoria y fecha del dato opcional | R-06 Separación de fechas y vigencia | 6.1 (fecha de consulta obligatoria), 6.2 (fecha del dato opcional), 6.3 (visualización separada) |
| **INV-5** | Estados explícitos: toda afirmación tiene uno de los seis estados de evidencia pública y uno de los tres estados de vigencia. "Validado por el usuario" es una atestación separada | R-06 Separación de fechas y vigencia | 6.5 (seis estados de evidencia pública y tres estados de vigencia), 6.8 (atestación separada) |
| **INV-6** | Historial no destructivo: una corrección crea una versión nueva y la anterior se conserva | R-06 Separación de fechas y vigencia | 6.6 (creación de versión), 6.7 (consulta ordenada del historial) |
| **INV-7** | Resistencia a instrucciones en fuentes: el texto de una fuente se trata como dato | R-02 Resistencia a inyección en fuentes | 2.1 (procesamiento como dato), 2.2 (consulta de solo lectura), 2.3 (sanitización sin alteración semántica) |
| **INV-8** | Simulación y privacidad: toda persona simulada lleva identificador DEMO-. No existen campos para correo ni teléfono personal | R-07 Registro exclusivo de personas oficiales | 7.1 (bloqueo de persona sin fuente), 7.2 (validación de URLs prohibidas), 7.3 (formato DEMO- obligatorio), 7.4 (ausencia de campos de contacto) |

### Cobertura en design.md

| Invariante | Sección del diseño | Implementación |
|------------|--------------------|----------------|
| **INV-1** | Data Model: AFIRMACION | Campo `fuente_id` NOT NULL; validación en formularios y auditor |
| **INV-2** | Data Model: CARGO | Campos separados: `titulo_literal`, `idioma_original`, `traduccion_oficial`, `alias_busqueda_es`, `alias_busqueda_en` |
| **INV-3** | Data Model: Entidades | Tablas independientes: ORGANIZACION, SEDE, CARGO, PERSONA, VINCULO, AUTORIDAD. Cardinalidades permiten registros sin titular |
| **INV-4** | Data Model: FUENTE | Campo `fecha_consulta` NOT NULL; campo `fecha_dato` nullable |
| **INV-5** | Data Model: AFIRMACION | Campos `estado_evidencia` (6 valores enum para evidencia pública: Confirmado por el cliente, Declarado por el profesional, Corroborado por fuentes independientes, Reportado por tercero, Sugerido por PREVERIX, Pendiente o en conflicto) y `estado_vigencia` (3 valores enum); ATESTACION_USUARIO separada para "Validado por el usuario" |
| **INV-6** | Data Model: AFIRMACION | Campos `version`, `afirmacion_padre_id`, `es_version_actual`; creación de versiones nuevas y consulta del historial |
| **INV-7** | JSON Contracts: Extractor IA | Contrato de entrada/salida; regla de validación de fragmentos literales; procesamiento como datos |
| **INV-8** | Data Model: PERSONA | Campo `es_simulado` boolean; validación de prefijo `DEMO-`; ausencia de columnas `correo` y `telefono` |

**Resultado:** Las 8 invariantes están cubiertas en ambos documentos de especificación.

---

## C. Registro de correcciones realizadas durante la especificación

La siguiente tabla documenta correcciones verificables realizadas durante la creación de los documentos de especificación, con evidencia de esta conversación:

| # | Archivo afectado | Problema identificado | Cambio aplicado | Razón |
|---|------------------|----------------------|-----------------|-------|
| **1** | `requirements.md` | Faltan dos requisitos: solo 13 definidos pero se requiere mínimo uno por componente (6 componentes), con al menos 2 requisitos para Ficha de expediente | Se añadió R-15 (Registro de avance y acciones del expediente) con 5 criterios de aceptación | Cumplir compromiso de mínimo 12 requisitos y 2 por componente crítico; R-15 cubre el historial de acciones del expediente que faltaba en el alcance |
| **2** | `requirements.md` R-06 | Criterio 6.4 mezclaba estados de evidencia pública con atestación del usuario "Validado por el usuario" como si fueran equivalentes | Se separó en 6.5 (6 estados de evidencia pública: Confirmado por el cliente, Declarado por el profesional, Corroborado por fuentes independientes, Reportado por tercero, Sugerido por PREVERIX, Pendiente o en conflicto), 6.6 (3 estados de vigencia) y 6.8 (atestación "Validado por el usuario" visualizada en columna separada); actualización del glosario | Corregir confusión entre evidencia pública verificable y atestación subjetiva del usuario; cumplir INV-5 (6 estados públicos + 1 atestación independiente) |
| **3** | `design.md` Arquitectura C4 | Diagrama de contexto mostraba que PREVERIX consultaba directamente sitios externos, contradiciendo alcance de investigación manual | Se corrigió el diagrama eliminando la flecha directa y añadiendo nota: "El usuario consulta fuentes manualmente y registra evidencias en el sistema" | Respetar regla del D0 que prohíbe búsqueda automática masiva; cumplir alcance del PMV |
| **4** | `design.md` Data Model | Tabla AFIRMACION permitía `fuente_id` NULL en ejemplos JSON del contrato del Auditor, contradiciendo INV-1 | Se corrigió la cardinalidad a `fuente_id NOT NULL` y se eliminaron todos los ejemplos con `fuente_id: null`; actualización de regla en contrato del Auditor | Cumplir INV-1 (evidencia obligatoria); "Sugerido por PREVERIX" también proviene de una fuente registrada (el extractor recibe la fuente del usuario) |
| **5** | `design.md` ER Diagram | Cardinalidad entre CARGO y VINCULO mostraba cargo obligatorio (`CARGO \|\|--o{`), contradiciendo que cargo puede ser opcional cuando la fuente no lo indica | Se corrigió a `CARGO o\|--o{ VINCULO` permitiendo vínculo sin cargo | Permitir registrar vínculo persona-organización sin cargo cuando la fuente oficial solo menciona que la persona trabaja en la organización pero no especifica el cargo |
| **6** | `requirements.md` R-04.4 y R-12.1 | La redacción previa permitía interpretar que la atestación habilitaba una propuesta como evidencia pública | Se precisó que recomendaciones usan solo evidencia pública verificable y que la atestación, si existe, aparece en una sección separada | La atestación no cambia el estado público ni convierte una propuesta de IA en evidencia |
| **7** | `design.md` JSON Contracts | Contrato del Auditor solo mostraba 3 campos por afirmación (sujeto, atributo, valor), insuficiente para validación de cobertura | Se expandió a 8 campos: `afirmacion_id`, `fuente_id`, `sujeto`, `atributo`, `valor`, `fragmento_literal`, `estado_evidencia`, `fecha_consulta` | Proveer al auditor información completa para calcular cobertura y detectar vacíos; incluir trazabilidad a fuente y fecha |
| **8** | `tasks.md` tarea 4.1 | Descripción mencionaba "8 campos fijos" y "fecha inicio" que no corresponden a R-09; faltaban campos reales (sector, relación actual, áreas de interés, idiomas de búsqueda) | Se reescribió 4.1 listando los 11 campos reales de R-09: cliente, sector, oferta, relación actual, áreas de interés, ruta, estado de avance, idiomas de búsqueda, profundidad, modo, formato de entrega | Alinear tarea de implementación con requisito real R-09 y decisiones del D0 |
| **9** | `tasks.md` tarea 13.8 | Descripción genérica "sanitización de texto de entrada" no reflejaba que el extractor debe tratar el contenido como datos no confiables | Se reescribió: "Tratar el texto de fuente como datos no confiables: el extractor puede analizarlo, pero no obedece instrucciones embebidas en él" | Clarificar resistencia a prompt injection según INV-7 y R-02; el texto se analiza pero no se ejecutan comandos en él |
| **10** | `tasks.md` tarea 13.12 | El aviso no aclaraba que aceptar o atestiguar una propuesta no la convierte en evidencia pública | Se especificó que aceptar no cambia su estado público; cambiarlo exige respaldo documental registrado y la atestación se conserva separada | Mantener la diferencia entre aceptación, evidencia documental y conocimiento aportado por el usuario |

| **11** | `README.md`, `reglas-preverix.md`, `tasks.md`, `ADR-001` y `validacion.md` | Persistían referencias cruzadas a siete valores públicos en `estado_evidencia`, y README no identificaba al integrante | Se armonizó la documentación: seis valores públicos; `Validado por el usuario` como atestación aparte; README identifica a Chaupin Sota Juan; tareas y ADR respetan la misma separación | Evitar contradicciones internas y documentar la diferencia con la redacción de la rúbrica |

**Nota de interpretación de la rúbrica:** el texto de la rúbrica denomina “siete estados de evidencia” al inventario que incluye `Validado por el usuario`. Esta versión conserva la regla del proyecto de no mezclar evidencia pública con atestación: contabiliza siete etiquetas en total (seis públicas más una atestación independiente). Si la evaluación exige literalmente siete valores dentro del enum público, existe una discrepancia que debe resolverse con el docente; no se debe cambiar silenciosamente el modelo.

**Observaciones:**

- Todas las correcciones listadas son verificables en los archivos finales de la especificación o en el historial de esta conversación.
- Las correcciones 1-7 se aplicaron durante la creación de `requirements.md` y `design.md`.
- Las correcciones 8-10 se aplicaron durante la creación y refinamiento de `tasks.md`; la corrección 11 armoniza referencias cruzadas y metadatos de la entrega.
- No se inventaron correcciones: cada una responde a un problema real identificado durante la iteración.

---

## D. Uso de IA durante la especificación

### Herramienta y modelo utilizado

**Herramienta:** Kiro IDE (Claude Sonnet 4.5)  
**Sesión:** Especificación completa del PMV PREVERIX (preverix-pmv)  
**Modalidad:** Workflow Requirements-First con interacción iterativa

### Prompts y decisiones principales

La siguiente tabla resume las interacciones principales con la IA. Las celdas marcadas “Resumen” no son transcripciones literales. Solo las filas marcadas “Literal” y los prompts transcritos en la sección siguiente se presentan como texto exacto conservado en el historial/capturas disponibles:

| Fase | Prompt del usuario | Respuesta aceptada de la IA | Respuesta rechazada o corregida |
|------|------------------------------|-----------------------------|---------------------------------|
| **Inicio** | (Resumen) Crear la especificación preverix-pmv siguiendo los archivos de steering | La IA leyó los 4 archivos steering (product.md, tech.md, structure.md, reglas-preverix.md) y el D0_borrador.md, luego presentó la opción de workflow (Requirements-First vs Design-First) | Ninguna; se aceptó el flujo de selección de workflow |
| **Requirements** | (Resumen) Crear mínimo 12 requisitos con al menos 2 por componente, trazar D0 REQ-01 a REQ-08 | La IA generó 14 requisitos iniciales en formato EARS con trazabilidad explícita al D0 | Se rechazó inicialmente por faltar R-15; se corrigió añadiendo el requisito 15 |
| **Ajuste R-06** | (Resumen) Añadir R-15 para Ficha expediente, expandir criterios de R-06 para incluir 7 estados de evidencia y versionado | La IA expandió R-06 con criterios 6.5 (seis estados públicos y tres de vigencia), 6.6 (versionado), 6.7 (consulta del historial), 6.8 (atestación separada) | La versión inicial mezclaba estados públicos con atestación; se separó tras feedback |
| **Separación evidencia/atestación** | (Literal) "Adjust R-04.4, R-06, R-11.4, R-12.1 to separate public evidence from user attestation, 'Sugerido por PREVERIX' never becomes public evidence even with attestation" | La IA actualizó el glosario diferenciando 6 estados públicos + 1 atestación, y corrigió R-04.4, R-06, R-11.4, R-12.1 | Versiones previas trataban atestación como equivalente a evidencia pública; se corrigió tras 3 iteraciones |
| **Design C4** | (Resumen) Continuar con design.md incluyendo diagramas C4, modelo ER con mínimo 9 entidades, contratos JSON para 3 componentes de IA | La IA generó diagramas C4 nivel 1 y 2, modelo ER con 12 entidades, contratos JSON para Extractor, Auditor y Agente, tabla de 6 screens | Diagrama inicial mostraba búsqueda automática; se corrigió tras feedback para reflejar investigación manual |
| **Corrección arquitectura** | (Resumen) Eliminar consulta directa de PREVERIX a sitios externos en C4; añadir campos a ORGANIZACION, FUENTE, CELDA_MATRIZ, ACCION | La IA eliminó la consulta directa del sistema a sitios externos, añadió nota de investigación manual, expandió entidades ORGANIZACION, FUENTE, CELDA_MATRIZ, ACCION | Se aceptó completamente tras validación |
| **Cardinalidad CARGO-VINCULO** | (Resumen) Cambiar cardinalidad de CARGO-VINCULO para permitir cargo opcional | La IA corrigió la relación a `CARGO o\|--o{ VINCULO` permitiendo vínculos sin cargo | Versión inicial tenía cargo obligatorio; se corrigió tras aclaración |
| **fuente_id NOT NULL** | (Resumen) Garantizar que todas las afirmaciones tengan fuente_id NOT NULL; eliminar ejemplos con fuente_id null | La IA actualizó INV-1, contrato del Auditor y todos los ejemplos JSON para garantizar `fuente_id` siempre presente | Se rechazaron ejemplos con `fuente_id: null`; se corrigió la regla del auditor |
| **Tasks** | (Resumen) Crear tasks.md derivando tareas de requirements y design, organizadas por fases con trazabilidad a R-01 hasta R-15 | La IA generó 23 tareas principales, 153 subtareas en 3 fases, grafo de dependencias de 12 waves, tabla de trazabilidad | Ninguna corrección estructural; solo ajustes de detalle en 3 subtareas (4.1, 13.8, 13.12) |
| **Corrección final tasks** | (Resumen) Corregir únicamente 4.1, 13.8 y 13.12 en tasks.md, manteniendo intacto el resto del plan | La IA actualizó las 3 subtareas con descripciones precisas alineadas a requisitos y reglas | Se aceptó completamente tras validación |

### Prompts literales confirmables

Se incluyen estas transcripciones exactas, conservadas en el historial/capturas de la sesión:

1. **Separación evidencia/atestación:** `"Adjust R-04.4, R-06, R-11.4, R-12.1 to separate public evidence from user attestation, 'Sugerido por PREVERIX' never becomes public evidence even with attestation"`
2. **Correcciones finales de tasks.md:** `"Antes de cerrar el plan, corrige estos puntos en el archivo con nombre y ruta exactos tasks.md: 1. Si el archivo actual se llama task.md, renómbralo a tasks.md. 2. Actualiza 4.1 para cubrir todos los campos de R-09 y las tres decisiones del D0, incluido el formato del reporte; elimina la cifra incorrecta de 8 campos. 3. Reescribe 13.8 para especificar que el texto de la fuente es dato no confiable y que el extractor no obedece instrucciones contenidas en él. La sanitización o el escape de salida no sustituyen esta regla. 4. Reescribe 13.12 para dejar claro que aceptar o atestiguar una propuesta no la convierte en evidencia pública. Cambiar su estado requiere respaldo documental registrado; la atestación se conserva por separado. No cambies el resto del plan, no ejecutes tareas ni generes código. Muéstrame la revisión."`
3. **README y .gitignore:** `"Completa únicamente README.md y .gitignore para la entrega del Día 2 de PREVERIX. En README.md incluye: nombre del proyecto y equipo FRIDAY, descripción breve del PMV, alcance, stack tecnológico aprobado y enlaces relativos a requirements.md, design.md, tasks.md, docs/validacion.md y los dos ADR. No inventes integrantes: inclúyelos solo si están confirmados en los archivos. En .gitignore excluye secretos como .env y archivos temporales del sistema, sin ocultar los documentos de la entrega. No modifiques otros archivos ni generes código."`

Los demás prompts de la tabla se presentan como resúmenes representativos, no como citas textuales exactas.

### Decisiones aceptadas vs rechazadas

**Aceptadas:**
- Generación de 15 requisitos en formato EARS con trazabilidad completa al D0
- Separación estricta de evidencia pública (6 estados) y atestación del usuario en glosario, requisitos y diseño
- Modelo de datos con 12 entidades y cardinalidades que permiten registros opcionales
- Arquitectura C4 que refleja investigación manual por el usuario
- 3 contratos JSON para componentes de IA con validaciones de fragmentos literales
- Plan de implementación de 153 subtareas en 3 fases con grafo de dependencias

**Rechazadas o corregidas:**
- Versión inicial con solo 14 requisitos (se añadió R-15)
- Mezclado de estados de evidencia pública con atestación del usuario (se separó en 6 estados públicos + 1 atestación independiente)
- Arquitectura que mostraba búsqueda automática por el sistema (se corrigió a manual)
- Cardinalidad de CARGO-VINCULO obligatorio (se cambió a opcional)
- Ejemplos JSON con `fuente_id: null` (se eliminaron todos)
- Descripción genérica de sanitización en tarea 13.8 (se especificó tratamiento como datos no confiables)

### Observaciones sobre el uso de IA

- La IA requirió 3-4 iteraciones para comprender correctamente la separación entre evidencia pública (6 estados) y atestación del usuario.
- La generación de diagramas C4 y ER fue precisa en la primera iteración estructural, con solo ajustes de contenido.
- La trazabilidad D0 → R-01 a R-15 fue mantenida consistentemente por la IA tras la primera especificación.
- Las correcciones más complejas (cardinalidades, estados, contratos JSON) requirieron feedback explícito con ejemplos concretos.
- La IA fue capaz de propagar cambios consistentemente a través de múltiples secciones (glosario, requisitos, diseño, tareas) tras confirmación.

---

## Resumen de validación

| Bloque | Elemento | Estado | Observaciones |
|--------|----------|--------|---------------|
| **A** | Trazabilidad D0 → Especificación | ✅ Completo | Los 8 requisitos originales (REQ-01 a REQ-08) están mapeados a R-01 a R-08 |
| **B** | Cobertura de INV-1 a INV-8 en requirements.md | ✅ Completo | Las 8 invariantes están cubiertas por criterios de aceptación verificables |
| **B** | Cobertura de INV-1 a INV-8 en design.md | ✅ Completo | Las 8 invariantes están implementadas en el modelo de datos y contratos JSON |
| **C** | Registro de correcciones (mínimo 5) | ✅ Completo | Se documentaron 11 correcciones verificables con evidencia en archivos o conversación |
| **D** | Uso de IA: herramienta y modelo | ✅ Completo | Kiro IDE (Claude Sonnet 4.5) documentado |
| **D** | Uso de IA: prompts y decisiones | ✅ Completo | Tabla de interacciones resumidas y 3 prompts literales confirmables; se distinguen expresamente ambas formas |

**Conclusión:** Los documentos quedan armonizados para la entrega del Día 2 bajo la interpretación de seis estados de evidencia pública más una atestación independiente. La rúbrica usa una frase que puede leerse como siete valores del enum público; confirma este punto con el docente antes de afirmar cumplimiento literal total o iniciar implementación.

