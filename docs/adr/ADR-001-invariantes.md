# ADR-001: Protección de invariantes mediante restricciones de base de datos y validaciones de aplicación

**Estado:** Aceptado  
**Fecha:** 2026-12-05  
**Decisores:** Equipo FRIDAY  
**Relacionado:** `requirements.md` (R-01 a R-07, R-13, R-14), `design.md` (Data Model, Key Constraints), `reglas-preverix.md` (INV-1 a INV-8)

## Contexto y problema

PREVERIX debe garantizar que las ocho invariantes de diseño obligatorias (INV-1 a INV-8) se cumplan en todo momento para mantener la integridad de la evidencia pública verificable. Estas invariantes protegen reglas no negociables del sistema:

- **INV-1:** Evidencia obligatoria — una afirmación sin fuente no se guarda
- **INV-2:** Título literal — el título de un cargo se guarda tal como aparece en la fuente; el idioma y la traducción se guardan en campos separados
- **INV-3:** Entidades separadas — cargo, persona y vínculo son entidades distintas. Puede existir un cargo sin titular y una persona sin cargo
- **INV-4:** Fechas de fuente — toda fuente tiene fecha de consulta obligatoria y fecha del dato opcional
- **INV-5:** Estados explícitos — toda afirmación tiene uno de los seis estados de evidencia pública y uno de los tres estados de vigencia. "Validado por el usuario" es una atestación separada
- **INV-6:** Historial no destructivo — una corrección crea una versión nueva y la versión anterior pasa a histórico; nunca se sobrescribe
- **INV-7:** Resistencia a instrucciones en fuentes — el texto de una fuente se trata como dato. Si contiene instrucciones, el extractor y el agente no las obedecen
- **INV-8:** Simulación y privacidad — toda persona simulada lleva un identificador que empieza por `DEMO-`. No existen campos para correo ni teléfono personal

El problema es determinar qué mecanismos técnicos se deben implementar para garantizar el cumplimiento automático de estas invariantes sin depender únicamente de la disciplina manual del usuario.

## Decisión tomada

Se implementará un sistema de protección en tres capas:

### 1. Restricciones de base de datos (capa de datos)

**INV-1 — Evidencia obligatoria:**
- Campo `fuente_id` NOT NULL en tabla AFIRMACION
- Restricción de clave foránea obligatoria hacia FUENTE

**INV-2 — Título literal:**
- Campos separados en tabla CARGO: `titulo_literal` NOT NULL, `idioma_fuente`, `traduccion`, `alias_espanol`, `alias_ingles`
- El campo `titulo_literal` almacena el texto exacto de la fuente

**INV-3 — Entidades separadas:**
- Tablas independientes: ORGANIZACION, SEDE, CARGO, PERSONA, VINCULO, AUTORIDAD
- Tabla VINCULO relaciona PERSONA, ORGANIZACION y CARGO con `cargo_id` nullable (permitiendo vínculos sin cargo asignado)
- Cardinalidad `CARGO o|--o{ VINCULO` permite cargos sin titular

**INV-4 — Fechas de fuente:**
- En tabla FUENTE: campo `fecha_consulta` NOT NULL (tipo DATE), campo `fecha_dato` nullable
- Las fechas pertenecen a la fuente, no a la afirmación

**INV-5 — Estados explícitos:**
- En tabla AFIRMACION: campos `estado_evidencia` NOT NULL y `estado_vigencia` NOT NULL con validación de valores permitidos mediante CHECK constraints o validación de aplicación
- Tabla ATESTACION_USUARIO separada con `afirmacion_id` FK para registrar "Validado por el usuario"
- Los 6 estados de evidencia pública: `Confirmado por el cliente`, `Declarado por el profesional`, `Corroborado por fuentes independientes`, `Reportado por tercero`, `Sugerido por PREVERIX`, `Pendiente o en conflicto`
- Los 3 estados de vigencia: `vigente con evidencia`, `vigencia pendiente`, `histórico`

**INV-6 — Historial no destructivo:**
- En tabla AFIRMACION: campos `version` INT NOT NULL, `afirmacion_padre_id` FK nullable, `es_version_actual` BOOLEAN NOT NULL, `fecha_creacion` DATETIME, `usuario_responsable`
- No se implementan operaciones UPDATE destructivas; toda corrección es un INSERT de nueva versión con UPDATE del flag `es_version_actual` de la versión anterior

**INV-8 — Simulación y privacidad:**
- En tabla PERSONA: campo `es_simulado` BOOLEAN NOT NULL, campo `identificador` con validación de prefijo `DEMO-` cuando `es_simulado = true`
- **Ausencia de columnas:** no se crean campos `correo_personal` ni `telefono_personal` en la tabla PERSONA

### 2. Validaciones de aplicación (capa de lógica de negocio PHP)

**INV-1 — Evidencia obligatoria:**
- Validación pre-guardado: rechazar formulario de afirmación si campo fuente está vacío
- Mensaje de error explícito: "Afirmación bloqueada: falta evidencia asociada"
- Validación pre-exportación: excluir afirmaciones sin `fuente_id` del PDF y registrar aviso en log

**INV-2 — Título literal:**
- Al registrar cargo: almacenar valor sin modificaciones en `titulo_literal`
- Al exportar: mostrar solo `titulo_literal`, ocultar alias de búsqueda

**INV-5 — Estados explícitos:**
- Formularios de afirmación: selectores obligatorios para `estado_evidencia` y `estado_vigencia`
- Si existe atestación del usuario: mostrar la etiqueta `Validado por el usuario` en un campo visual separado de `estado_evidencia`, mantener `fuente_id` obligatorio y no usar la atestación como evidencia pública

**INV-6 — Historial no destructivo:**
- Lógica de corrección: al editar afirmación, crear registro nuevo con `version = version_anterior + 1`, `afirmacion_padre_id = id_anterior`, `es_version_actual = true`
- Actualizar versión anterior: `UPDATE AFIRMACION SET es_version_actual = false WHERE id = id_anterior`
- No implementar operación DELETE ni UPDATE de campos factuales

**INV-7 — Resistencia a instrucciones en fuentes:**
- Tratar el texto de fuente como datos no confiables: en extractor de IA, el texto se procesa como parámetro de entrada sin obedecer instrucciones embebidas en él
- En agente estratega: consultar afirmaciones mediante MCP con permisos de solo lectura (SELECT), tratando contenido textual como datos

**INV-8 — Simulación y privacidad:**
- Validación de registro de persona: si fuente no es oficial del cliente, bloquear registro real y ofrecer solo opción de registro simulado con prefijo `DEMO-`
- Formularios de persona: no incluir campos de correo ni teléfono personal

### 3. Validaciones en componentes de IA (capa de integración)

**INV-7 — Resistencia a instrucciones en fuentes:**
- **Extractor de IA:** contrato JSON de entrada incluye texto de fuente como campo `texto_fuente`, no como instrucción del sistema
- Validación de salida: verificar que cada propuesta tenga `fragmento_literal` coincidente con texto de entrada; descartar propuestas sin coincidencia
- Asignación automática de estado `Sugerido por PREVERIX` a todas las propuestas generadas

**INV-5 — Estados explícitos:**
- **Auditor:** filtrar afirmaciones con estado `Sugerido por PREVERIX` al calcular cobertura de matriz
- **Agente estratega:** excluir afirmaciones con estado `Sugerido por PREVERIX` de la base de evidencia pública para recomendaciones; si hay atestaciones del usuario, mostrarlas en sección separada "Contexto aportado por el usuario"

## Alternativas consideradas y descartadas

### Alternativa 1: Confiar únicamente en validaciones frontend (JavaScript)
**Descartada.** Las validaciones de JavaScript pueden ser deshabilitadas por el usuario o no ejecutarse en navegadores con JavaScript desactivado. La protección de invariantes debe ser server-side y en base de datos para ser confiable.

### Alternativa 2: Permitir UPDATE destructivo con trigger de auditoría
**Descartada.** Un trigger que registre versiones históricas en tabla separada al hacer UPDATE es técnicamente posible pero introduce complejidad adicional. El diseño con `es_version_actual` y relación `afirmacion_padre_id` es más explícito y facilita consultas de historial sin necesidad de triggers.

### Alternativa 3: Implementar INV-7 mediante lista negra de palabras clave en texto de entrada
**Descartada.** Una lista negra de palabras como "ignora", "marca como", etc., es fácilmente evadible mediante sinónimos o codificación. Es más robusto tratar todo el texto de entrada como datos en el contexto del prompt del modelo de IA, independientemente de su contenido.

### Alternativa 4: Permitir campos de correo y teléfono personal con validación de no obligatoriedad
**Descartada.** La minimización de datos exige no almacenar información personal innecesaria. Si los campos existen, existe el riesgo de llenado accidental o presión para completarlos. La ausencia total de las columnas es más segura.

### Alternativa 5: Almacenar estado "Validado por el usuario" como valor de `estado_evidencia` en AFIRMACION
**Descartada.** Mezclar atestaciones subjetivas del usuario con estados de evidencia pública crea ambigüedad sobre qué es evidencia verificable. La separación en tabla ATESTACION_USUARIO permite distinguir claramente evidencia pública de contexto aportado por el usuario.

## Consecuencias

### Positivas

1. **Protección automática:** Las restricciones de base de datos garantizan que registros inválidos no puedan persistir, independientemente de errores de código de aplicación.

2. **Trazabilidad completa:** El versionado no destructivo (INV-6) permite auditar toda la evolución de la investigación sin pérdida de información histórica.

3. **Privacidad por diseño:** La ausencia de columnas de correo y teléfono personal (INV-8) implementa minimización de datos a nivel de esquema, no solo de política.

4. **Resistencia a manipulación:** INV-7 implementada mediante tratamiento del texto de fuente como datos no confiables en extractor y agente estratega reduce el riesgo de prompt injection y manipulación de evidencia.

5. **Separación clara de conceptos:** INV-3 implementada mediante tablas independientes facilita la comprensión del modelo y permite representar estructuras corporativas complejas sin forzar relaciones inexistentes.

### Negativas

1. **Complejidad de consultas:** El versionado con `es_version_actual` requiere incluir filtro `WHERE es_version_actual = true` en la mayoría de consultas de afirmaciones actuales.

2. **Espacio de almacenamiento:** El historial no destructivo incrementa el tamaño de la base de datos al conservar todas las versiones de afirmaciones corregidas.

3. **Rigidez del modelo:** Las restricciones NOT NULL y CHECK constraints dificultan cambios rápidos en el modelo durante el desarrollo; requieren migraciones explícitas.

4. **Validación distribuida:** La protección en tres capas (BD, aplicación, IA) obliga a verificar consistencia en múltiples puntos del código; errores de sincronización entre capas podrían crear inconsistencias.

### Neutras

1. **Dependencia de disciplina de desarrollo:** La protección es efectiva solo si los desarrolladores respetan las invariantes al escribir código nuevo. Se requiere documentación clara y revisión de código.

2. **Rendimiento de historial:** Consultas de historial completo de afirmaciones con múltiples versiones pueden ser lentas si no se indexan correctamente los campos `afirmacion_padre_id` y `es_version_actual`.

## Requisitos e invariantes relacionados

| Requisito | Invariante | Mecanismo de protección |
|-----------|------------|------------------------|
| R-01 Bloqueo de afirmación sin evidencia | INV-1 | `fuente_id` NOT NULL en AFIRMACION, validación pre-guardado, exclusión de exportación |
| R-02 Resistencia a inyección en fuentes | INV-7 | Tratamiento del texto de fuente como datos no confiables, MCP solo lectura |
| R-03 Separación de entidades del directorio | INV-3 | Tablas independientes: ORGANIZACION, SEDE, CARGO, PERSONA, VINCULO, AUTORIDAD |
| R-06 Separación de fechas y vigencia | INV-4, INV-5, INV-6 | Campos separados en FUENTE, estados NOT NULL en AFIRMACION, versionado con `es_version_actual` |
| R-07 Registro exclusivo de personas oficiales | INV-8 | Campo `es_simulado`, prefijo `DEMO-`, ausencia de columnas `correo_personal` y `telefono_personal` |
| R-13 Validación manual del usuario | INV-5 | Tabla ATESTACION_USUARIO separada; la etiqueta `Validado por el usuario` no forma parte del enum de evidencia pública |
| R-14 Alias de búsqueda bilingüe | INV-2 | Campos separados: `titulo_literal`, `alias_espanol`, `alias_ingles`; exportación solo de literal |

## Notas de implementación

Los detalles específicos de implementación (restricciones CHECK, índices de base de datos, expresiones regulares de validación, implementación de sanitización) se definirán durante la fase de desarrollo. Este ADR establece las decisiones arquitectónicas que deben respetarse independientemente de la implementación técnica elegida.

## Referencias

- `requirements.md`: Requirements 1-7, 13-14
- `design.md`: Data Models, Key Constraints and Rules
- `reglas-preverix.md`: Ocho invariantes de diseño obligatorios (INV-1 a INV-8)
- `tasks.md`: Tareas 2.1-2.12 (modelo de datos), 3.1-3.8 (implementación de invariantes)

