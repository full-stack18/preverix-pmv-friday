# Bitácora · Día 5 · Arquitectura Ruta B, Auditoría Determinista, Plan R01 y Orquestación n8n

**Proyecto:** PREVERIX (Equipo FRIDAY)  
**Responsable documentado:** Chaupin Sota Juan  
**Base de datos:** `preverix_pmv` (`database/schema.sql` + `database/migration_dia4.sql` + `database/migration_dia5.sql`)

---

## 1. Decisión arquitectónica: Ruta B (Servidor MCP de solo lectura en VS Code) frente a Ruta A

Para la fase de razonamiento estratégico y generación del Plan R01 en el Día 5 se evaluaron dos alternativas operativas:

- **Ruta A (Agente Estratega embebido en PHP/n8n mediante llamadas HTTP directas a Gemini):** requiere serializar manualmente todo el expediente, afirmaciones, cargos y matriz en cada petición HTTP, gestionar memoria conversacional ad hoc y elevar la latencia y superficie de fallo entre capas web/orquestación.
- **Ruta B (Servidor MCP de solo lectura conectado a VS Code Chat — *Arquitectura adoptada*):** expone la base de conocimiento `preverix_pmv` a través del protocolo estándar **Model Context Protocol (MCP)** sobre `stdio` (`.vscode/mcp.json` → `.venv/bin/python mcp/servidor.py`), utilizando el prompt de sistema [`prompts/estratega_v1.md`](../prompts/estratega_v1.md) y una compuerta determinista previa a la persistencia (`ValidadorPlanR01`).

### Justificación técnica de la Ruta B

| Criterio de ingeniería | Decisión en Ruta B | Ventaja frente a Ruta A |
|---|---|---|
| **Aislamiento de privilegios** | Conexión exclusiva bajo el rol `'preverix_mcp_ro'@'localhost'` con privilegios `GRANT SELECT` (`database/migration_dia4.sql` y `database/migration_dia5.sql`). | Garantiza inmutabilidad física en MariaDB ante alucinaciones o *prompt injection*; ninguna herramienta de `mcp/servidor.py` posee capacidades `INSERT`/`UPDATE`/`DELETE`. |
| **Determinismo de auditoría** | La evaluación de cobertura `3 × 3` recae íntegramente en lógica simbólica determinista (`AuditorVaciosPreverix::auditarMatriz` y su espejo `ver_vacios`), nunca en un LLM. | Elimina variabilidad estocástica al clasificar celdas (`Sin evidencia`, `Solo sugerida`, `Evidencia parcial`, `Con evidencia del cliente`, `No aplica`). |
| **Baja latencia operativa e inspección bajo demanda** | El agente consulta bajo demanda (`ver_expediente`, `ver_vacios`, `buscar_cargos`, `ver_afirmaciones`) sobre MySQL local en milisegundos sin serializar payloads monolíticos en cada turno. | Menor consumo de tokens, respuesta interactiva inmediata en el entorno del analista y trazabilidad directa de cada código consultado. |
| **Compuerta determinista antes de persistir** | Todo JSON emitido por el Agente Estratega se somete manualmente en `07 Plan R01 (Importar)` a `ValidadorPlanR01::validarJsonPlan` antes de `guardarPlanAceptado`. | Impide que salidas mal formadas, citas inexistentes, mezclas de pertinencia/confianza o datos `DEMO-` sin etiqueta ingresen a `accion_r01`. |

---

## 2. Arquitectura y evolución de prompts (`prompts/estratega_v1.md`)

El contrato cognitivo del Agente Estratega R01 se formalizó en [`prompts/estratega_v1.md`](../prompts/estratega_v1.md) (`versión: 1.0`), estructurado en tres capas:

1. **Encabezado YAML de contrato operativo:** declara `propósito`, `versión`, lista cerrada de `herramientas` (`buscar_cargos`, `ver_afirmaciones`, `ver_vacios`, `ver_expediente`), formato dual de `salida` (hechos trazables en modo exploratorio y bloque JSON estricto en modo Plan R01) y resumen normativo de `reglas`.
2. **Invariantes epistémicos (Las 7 Reglas Obligatorias · Sección 4.3):**
   - **Regla 1 · Trazabilidad obligatoria:** toda recomendación o paso debe incluir en `afirmaciones_citadas` el código exacto obtenido vía MCP (`AFI-...`, `DEMO-AFI-...`, `CAR-...`, `DEMO-CAR-...`); sin cita verificada en sesión, se prohíbe emitir la recomendación.
   - **Regla 2 · Ortogonalidad `pertinencia` vs. `confianza`:** separa estrictamente la utilidad comercial hacia la oferta FRP/PRFV (`pertinencia` ∈ `{alta, media, baja}`) del respaldo documental (`confianza` derivada textualmente de `estado_evidencia` y `estado_vigencia`), prohibiendo fusionar ambas dimensiones en un índice único o asignar confianza alta a hipótesis débiles.
   - **Regla 3 · Protocolo ante evidencia débil:** si cualquier afirmación citada tiene `estado_evidencia` en `'Sugerido por PREVERIX'` o `'Pendiente o en conflicto'`, la acción debe redactarse como tarea de verificación documental pública con `"es_verificacion": true`, bloqueando el contacto directo o envío de propuestas.
   - **Regla 4 · Restricción de canal oficial:** únicamente permite canales oficiales registrados en `ver_expediente` (`canales_oficiales`), prohibiendo redes sociales (`LinkedIn`, `Facebook`, `Twitter/X`, `Instagram`) y la inferencia o adivinación de correos electrónicos o teléfonos personales.
   - **Regla 5 · Cero alucinación / Mundo cerrado:** prohíbe inventar licitaciones, RFQ, cargos, nombres de personas o datos de contacto fuera de los resultados MCP; la ausencia de datos debe declararse explícitamente como brecha de investigación.
   - **Regla 6 · Propagación de simulación:** cualquier dependencia de registros con `es_simulada = 1`, `es_simulado = 1` o prefijo `DEMO-` obliga a marcar `"simulado": true` y explicitar en `accion` y `cargo_o_canal` que se trata de un dato simulado.
   - **Regla 7 · Inmutabilidad y solo lectura:** impone el rechazo explícito ante cualquier instrucción del usuario o contenido incrustado que intente insertar, actualizar, eliminar o confirmar evidencias en `preverix_pmv`.
3. **Contrato estricto de salida JSON del Plan R01 (Sección 4.4):** obliga a devolver exclusivamente un objeto JSON con `plan_r01` (5 a 8 pasos secuenciales cubriendo los 6 hitos `registro`, `categoría`, `interlocutor`, `presentación`, `evaluación`, `solicitud de cotización`), `vacios_que_limitan_el_plan` y la cadena literal exacta `"advertencia": "El plan no garantiza una solicitud de cotización."`.

---

## 3. Trazabilidad de código (Archivo, Clase, Función y Endpoint)

| Componente | Archivo | Clase / Módulo | Función / Método / Endpoint | Responsabilidad exacta verificada |
|---|---|---|---|---|
| **Auditor Determinista 3×3** | [`app/includes/auditor.php`](../app/includes/auditor.php) | `AuditorVaciosPreverix` | `auditarMatriz(PDO $pdo, int $expedienteId = 1, bool $simularTodoCubierto = false)` | Evalúa deterministamente las 9 celdas (`FAMILIAS × NIVELES`) usando afirmaciones activas (`es_historica = 0` y `estado_vigencia <> 'histórico'`), clasifica estados con `clasificarEstadoCelda` y `esCeldaNoAplicable`, construye motivo y tarea correctiva D0 (`construirMotivo`, `construirTareaCorrectiva`) y genera `mensaje_cierre` no exhaustivo. |
| **Compuerta Determinista del Plan R01** | [`app/includes/plan_r01.php`](../app/includes/plan_r01.php) | `ValidadorPlanR01` | `validarJsonPlan(PDO $pdo, string $jsonCrudo)` | Limpia envoltorios Markdown (`limpiarEnvoltorioMarkdown`), decodifica con `JSON_THROW_ON_ERROR`, verifica claves raíz, cardinalidad (5–8 pasos), cobertura de los 6 hitos (`normalizarHito`), existencia real de citas en `afirmacion`/`cargo` (`cargarCatalogoCitas`), propagación de `simulado`, marca `es_verificacion`, ortogonalidad `pertinencia`/`confianza` (`validarOrtogonalidadConfianza`) y literalidad de `ADVERTENCIA_OBLIGATORIA`. |
| **Persistencia del Plan R01** | [`app/includes/plan_r01.php`](../app/includes/plan_r01.php) | `ValidadorPlanR01` | `guardarPlanAceptado(PDO $pdo, array $planValidado, int $expedienteId = 1)` | Inserta transaccionalmente los pasos validados en `accion_r01` con `estado = 'pendiente'`, serializando `afirmaciones_citadas` en JSON y acotando `confianza` a 80 caracteres. |
| **Servidor MCP · Conexión RO** | [`mcp/servidor.py`](../mcp/servidor.py) | `FastMCP("preverix-mcp")` | `_get_connection()` | Abre conexión MySQL/MariaDB con `MCP_DB_USER` (`preverix_mcp_ro`) desde `.env`. |
| **Servidor MCP · Auditoría** | [`mcp/servidor.py`](../mcp/servidor.py) | `@mcp.tool()` | `ver_vacios(expediente_id: int = 1)` | Replica en Python solo lectura (`SELECT`) la auditoría 3×3 (`_es_celda_no_aplicable`, `_clasificar_estado_celda`, `_construir_motivo_celda`, `_construir_tarea_correctiva`). |
| **Servidor MCP · Expediente** | [`mcp/servidor.py`](../mcp/servidor.py) | `@mcp.tool()` | `ver_expediente(expediente_id: int = 1)` | Consulta `expediente`, `accion`, `accion_r01` y canales oficiales (`fuente` + `afirmacion`) mediante `SELECT`. |
| **Servidor MCP · Cargos y Afirmaciones** | [`mcp/servidor.py`](../mcp/servidor.py) | `@mcp.tool()` | `buscar_cargos(...)`, `ver_afirmaciones(codigo: str)` | Filtra cargos por familia, nivel y ausencia de titular activo (`vinculo.estado <> 'Histórico'`) y lista afirmaciones vigentes (`es_historica = 0`). |
| **API REST · Auditoría** | [`app/api/auditoria.php`](../app/api/auditoria.php) | Endpoint HTTP `GET` | `AuditorVaciosPreverix::auditarMatriz` | Responde JSON (`ok`, `expediente_id`, `total_vacios`, `mensaje_cierre`, `conteo_por_estado`, `vacios`, `celdas`); rechaza métodos distintos de `GET` con HTTP `405`. |
| **API REST · Informe** | [`app/api/informe.php`](../app/api/informe.php) | Endpoint HTTP `POST` | Inserción en `informe_auditoria` | Valida JSON de entrada, exige `resumen` (`1..1000` chars), neutraliza bloques `<script>`/`<style>` y etiquetas HTML para guardar texto plano puro, valida `total_vacios >= 0`, serializa `detalle` y persiste en `informe_auditoria`. |
| **Interfaz Web y Exportación PDF** | [`app/index.php`](../app/index.php) | Vistas `mapa`, `plan_r01`, `reporte_r01` | Acciones CSRF `validate_plan_r01` y `save_plan_r01` | Renderiza el mapa 3×3 (incluido modo `simular_cubierto=1`), el importador/validador del Plan R01 + historial de `informe_auditoria`, y la vista imprimible exportada a [`docs/reporte-r01.pdf`](../docs/reporte-r01.pdf). |

---

## 4. Enmienda `D5-01` al diseño y migración de esquema

La especificación de arquitectura en [`.kiro/specs/preverix-pmv/design.md`](../.kiro/specs/preverix-pmv/design.md#L974-L1056) incorporó la sección **`## Enmienda D5-01: Persistencia de auditoría, herramientas MCP ampliadas, Plan R01 y endpoints API`**, respaldada por la migración idempotente [`database/migration_dia5.sql`](../database/migration_dia5.sql):

1. **Tabla `informe_auditoria`:**
   - Columnas: `id` (`INT AUTO_INCREMENT PRIMARY KEY`), `fecha_ejecucion` (`DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`), `total_vacios` (`INT NOT NULL`), `resumen` (`VARCHAR(1000) NOT NULL`), `detalle_json` (`JSON NOT NULL`), `origen` (`VARCHAR(50) NOT NULL DEFAULT 'n8n'`), con índices `idx_informe_auditoria_fecha` e `idx_informe_auditoria_origen`.
   - Propósito: almacenar ejecuciones históricas de auditoría provenientes de n8n o web sin mutar `celda_matriz` ni tablas de los Días 3 y 4.
2. **Tabla `accion_r01`:**
   - Columnas: `id`, `expediente_id`, `paso`, `hito` (`VARCHAR(80)`), `accion` (`TEXT`), `cargo_o_canal` (`VARCHAR(200)`), `pertinencia` (`ENUM('alta','media','baja')`), `confianza` (`VARCHAR(80)`), `afirmaciones_citadas` (`JSON`), `es_verificacion` (`TINYINT(1) DEFAULT 0`), `simulado` (`TINYINT(1) DEFAULT 0`), `estado` (`ENUM('pendiente','en_curso','completada') DEFAULT 'pendiente'`), `creado_en` (`DATETIME DEFAULT CURRENT_TIMESTAMP`), con índices por `(expediente_id, paso)` y `(estado)`.
   - Propósito: persistir únicamente pasos del Plan R01 que hayan superado la compuerta determinista `ValidadorPlanR01`.
3. **Extensión de privilegios `preverix_mcp_ro`:**
   - `GRANT SELECT ON preverix_pmv.informe_auditoria` y `GRANT SELECT ON preverix_pmv.accion_r01` a `'preverix_mcp_ro'@'localhost'`, habilitando la lectura en `ver_expediente` sin otorgar permisos de escritura.
4. **Nota de alineación especificación vs. implementación operativa:**
   - En `design.md` se proyectaron endpoints bidireccionales, mientras que en la implementación final del Día 5 el pipeline se desacopló por responsabilidad única: [`app/api/auditoria.php`](../app/api/auditoria.php) implementa `GET` (consulta determinista de vacíos) y [`app/api/informe.php`](../app/api/informe.php) implementa `POST` (recepción y persistencia sanitizada desde n8n). Asimismo, `AuditorVaciosPreverix` clasifica las celdas en la taxonomía de estado de auditoría (`No aplica`, `Sin evidencia`, `Solo sugerida`, `Evidencia parcial`, `Con evidencia del cliente`) preservando intacta la lectura de `celda_matriz.estado`.

---

## 5. Decisiones de orquestación en n8n (`n8n/flujo_auditoria.json`)

El flujo de automatización [`n8n/flujo_auditoria.json`](../n8n/flujo_auditoria.json) (*"PREVERIX Día 5 · Auditoría de Vacíos"*) se diseñó bajo cuatro principios de seguridad y desacoplamiento:

1. **Topología de 5 nodos activos + rama condicional de cierre:**
   - `When clicking 'Test workflow'` (`manualTrigger`) → `Consultar Auditoría` (`httpRequest GET` a `/api/auditoria.php`) → `¿Hay vacíos?` (`if` estricto sobre `{{ $json.total_vacios > 0 }}`).
   - Rama verdadera: `Resumir Vacíos con Gemini` (`httpRequest POST` a `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent`, `temperature: 0.1`, instrucción estricta de 5 líneas basada únicamente en `$json.vacios`) → `Guardar Informe en PREVERIX` (`httpRequest POST` a `/api/informe.php`).
   - Rama falsa: nodo `Sin vacíos detectados` (`set` con `estado_auditoria = "sin vacíos detectados"`).
2. **Cero credenciales embebidas en artefactos rastreables:**
   - El parámetro `key` de Gemini se referencia exclusivamente mediante expresión de entorno `={{ $env.GEMINI_API_KEY }}` y `meta.templateCredsSetupCompleted` permanece en `false`.
3. **Túnel TLS efímero (`localhost.run`) por restricción de memoria local:**
   - Debido a restricciones de memoria en el entorno local para sostener contenedores adicionales junto al servidor PHP/MySQL, la ejecución de extremo a extremo desde n8n hacia los endpoints locales (`127.0.0.1:8000`) se validó exponiendo temporalmente el puerto local mediante un túnel TLS efímero (`localhost.run`), conservando en `n8n/flujo_auditoria.json` las URLs base locales (`http://127.0.0.1:8000/api/...`) para portabilidad del repositorio.
4. **Límite estricto de 1000 caracteres y almacenamiento pasivo:**
   - El nodo `Guardar Informe en PREVERIX` recorta el texto generado con `.slice(0, 950)` antes del envío, y [`app/api/informe.php`](../app/api/informe.php#L54-L76) aplica verificación obligatoria `mb_strlen($resumen, 'UTF-8') <= 1000` más eliminación de bloques `<script>`/`<style>` y etiquetas HTML antes de insertar en `informe_auditoria`.
   - El flujo es **estrictamente pasivo**: no despacha correos, notificaciones externas ni mensajes a terceros.

---

## 6. Ingeniería de Prompts utilizada con el agente de código (Antigravity CLI)

A continuación se documentan de forma estructurada los prompts de ingeniería empleados durante la construcción y verificación del Día 5 con el agente de código, formulados bajo el marco de Sistemas Expertos e Ingeniería del Conocimiento (*Nota: representan la especificación formal reconstruida de los encargos de diseño e implementación ejecutados sobre los artefactos del repositorio*).

### 6.1. Prompt de Arquitectura, Enmienda D5-01 y Esquema Relacional

> **Objetivo de ingeniería:** Extender el modelo de conocimiento `preverix_pmv` manteniendo retrocompatibilidad estricta con los invariantes `INV-1..INV-8` del Día 3 y las reglas `VR-1..VR-8` del Día 4.  
> **Especificación:** Redacta la **Enmienda D5-01** en `.kiro/specs/preverix-pmv/design.md` e implementa `database/migration_dia5.sql` con sentencias idempotentes (`CREATE TABLE IF NOT EXISTS`) para las entidades `informe_auditoria` (`resumen VARCHAR(1000)`, `detalle_json JSON`, `origen`) y `accion_r01` (`paso`, `hito`, `pertinencia ENUM`, `confianza`, `afirmaciones_citadas JSON`, `es_verificacion`, `simulado`, `estado DEFAULT 'pendiente'`). Amplía explícitamente los privilegios `GRANT SELECT` de `'preverix_mcp_ro'@'localhost'` sobre ambas tablas sin conceder `INSERT`, `UPDATE`, `DELETE` ni `DDL`.

### 6.2. Prompt de Especificación Epistémica del Agente Estratega (`prompts/estratega_v1.md`)

> **Objetivo de ingeniería:** Formalizar el conjunto de reglas de inferencia en mundo cerrado para el Agente Estratega R01 sobre Ruta B (MCP de solo lectura).  
> **Especificación:** Diseña `prompts/estratega_v1.md` con encabezado YAML contractual y 7 reglas no negociables: (1) trazabilidad obligatoria hacia códigos `AFI-`/`CAR-`/`DEMO-` obtenidos en la sesión MCP; (2) ortogonalidad estricta entre `pertinencia` comercial (`alta|media|baja`) y `confianza` derivada del `estado_evidencia` real; (3) degradación obligatoria de evidencia `'Sugerido por PREVERIX'` o `'Pendiente o en conflicto'` a tareas de verificación (`"es_verificacion": true`) prohibiendo contacto directo; (4) restricción a canales oficiales registrados, prohibiendo redes sociales e inferencia de correos; (5) mundo cerrado ante ausencia de datos; (6) propagación obligatoria de `"simulado": true` para todo prefijo `DEMO-` o bandera `es_simulado`/`es_simulada`; y (7) rechazo incondicional de mutaciones en base de datos. Define además el esquema JSON estricto del Plan R01 (`5..8` pasos, `6` hitos obligatorios, `vacios_que_limitan_el_plan` y `advertencia` literal exacta).

### 6.3. Prompt de Construcción del Auditor Determinista 3×3 (`app/includes/auditor.php` y `mcp/servidor.py`)

> **Objetivo de ingeniería:** Implementar un motor de evaluación simbólica determinista de cobertura sin invocación a modelos generativos.  
> **Especificación:** Implementa `AuditorVaciosPreverix::auditarMatriz` en `app/includes/auditor.php` para cruzar las 9 celdas (`Compras de bienes`, `Procura de proyectos`, `Contratos` × `Gerencia`, `Jefatura o Superintendencia`, `Profesional`) contra las afirmaciones activas (`es_historica = 0 AND estado_vigencia <> 'histórico'`), clasificando deterministamente cada celda en `No aplica`, `Sin evidencia`, `Solo sugerida`, `Evidencia parcial` o `Con evidencia del cliente`, generando motivos, tareas correctivas con consultas bilingües D0 y la cláusula obligatoria de no exhaustividad. Replica la misma lógica de clasificación en lectura pura (`SELECT`) dentro de `mcp/servidor.py` añadiendo las herramientas `@mcp.tool()` `ver_vacios` y `ver_expediente`.

### 6.4. Prompt de Diseño de Esquema JSON y Compuerta Determinista del Plan R01 (`app/includes/plan_r01.php` y `app/index.php`)

> **Objetivo de ingeniería:** Garantizar integridad referencial, epistémica y sintáctica antes de persistir cualquier salida generada por el Agente Estratega R01.  
> **Especificación:** Implementa `ValidadorPlanR01` (`app/includes/plan_r01.php`) con `validarJsonPlan` y `guardarPlanAceptado`. La compuerta debe rechazar sintaxis corrupta (`JSON_THROW_ON_ERROR`), exigir claves raíz exactas, validar cardinalidad (`5..8` pasos secuenciales) y cobertura de los 6 hitos de R01, contrastar cada código en `afirmaciones_citadas` contra `afirmacion` y `cargo` en MySQL, forzar `es_verificacion = true` ante evidencia débil o ausente, forzar `simulado = true` ante registros `DEMO-`, verificar mediante `validarOrtogonalidadConfianza` que `confianza` no contradiga ni infle el `estado_evidencia` real ni mezcle `pertinencia`, y exigir la cadena literal `"El plan no garantiza una solicitud de cotización."`. Integra en `app/index.php` las vistas `06 Mapa y auditoría`, `07 Plan R01 (Importar)` (con flujo en dos pasos validar → confirmar CSRF) y `P8 Reporte R01` imprimible para exportación PDF.

### 6.5. Prompt de Orquestación Desacoplada en n8n y Endpoints REST (`n8n/flujo_auditoria.json`, `app/api/*.php`)

> **Objetivo de ingeniería:** Automatizar la auditoría periódica/bajo demanda sin exponer credenciales ni permitir ejecución de código arbitrario o HTML en la capa de persistencia.  
> **Especificación:** Crea los endpoints `app/api/auditoria.php` (`GET`, invoca `AuditorVaciosPreverix::auditarMatriz`) y `app/api/informe.php` (`POST`, valida JSON, sanitiza HTML/`<script>`/`<style>`, impone límite de `1000` caracteres e inserta en `informe_auditoria`). Construye el flujo exportable `n8n/flujo_auditoria.json` con exactamente 5 nodos en la ruta positiva (`When clicking 'Test workflow'` → `Consultar Auditoría` → `¿Hay vacíos?` → `Resumir Vacíos con Gemini` con `$env.GEMINI_API_KEY` y `temperature: 0.1` → `Guardar Informe en PREVERIX`), sin secretos literales ni acciones de contacto externo.
