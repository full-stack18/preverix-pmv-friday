# ADR-002: Versionado no destructivo de afirmaciones mediante historial incremental

**Estado:** Aceptado  
**Fecha:** 2026-12-05  
**Decisores:** Equipo FRIDAY  
**Relacionado:** `requirements.md` (R-06), `design.md` (AFIRMACION entity), `reglas-preverix.md` (INV-6)

## Contexto y problema

Durante la investigación comercial de PREVERIX, el usuario descubre información nueva que corrige o amplía afirmaciones previamente registradas. Por ejemplo:

- Una fuente inicial indica "Gerente de Compras" pero una fuente posterior revela que el cargo correcto es "Gerente de Abastecimiento"
- Una afirmación marcada como "vigente con evidencia" debe actualizarse a "histórico" al descubrir que el profesional ya no ocupa el cargo
- Un fragmento literal requiere corrección tras revisar la fuente original con mayor detenimiento

El problema es cómo gestionar estas correcciones sin perder el historial de investigación. Sobrescribir la versión anterior elimina trazabilidad; eliminar el registro anterior destruye evidencia de decisiones pasadas.

La invariante INV-6 establece: "Historial no destructivo — una corrección crea una versión nueva y la versión anterior pasa a histórico; nunca se sobrescribe."

El requisito R-06 (criterio 6.6) especifica: "CUANDO el usuario corrija una afirmación existente, EL sistema DEBE crear una nueva versión de la afirmación con número de versión incremental, fecha de modificación y usuario responsable, y marcar la versión anterior como histórica sin sobrescribirla ni eliminarla."

Decisiones arquitectónicas necesarias:
1. ¿Qué campos de AFIRMACION deben incluirse en el versionado?
2. ¿Cómo distinguir la versión actual de las versiones históricas?
3. ¿Cómo consultar eficientemente la versión actual sin filtrar historial en cada query?
4. ¿Cómo mostrar el historial completo al usuario cuando lo solicite?

## Decisión tomada

Se implementará un sistema de versionado no destructivo mediante campos de metadatos en la misma tabla AFIRMACION, con las siguientes características:

### Esquema de versionado

La tabla AFIRMACION incluye los siguientes campos de versionado:

```
AFIRMACION {
    int id PK
    int fuente_id FK
    string sujeto
    string atributo
    string valor
    text fragmento_literal
    string estado_evidencia
    string estado_vigencia
    int version                    -- Número de versión incremental (1, 2, 3, ...)
    int afirmacion_padre_id FK     -- Referencia a la versión inmediatamente anterior (nullable)
    boolean es_version_actual      -- Flag: true solo para la versión vigente
    datetime fecha_creacion        -- Timestamp de creación de esta versión
    string usuario_responsable     -- Usuario que creó esta versión
}
```

### Comportamiento de creación de versión

**Creación de afirmación inicial:**
- `version = 1`
- `afirmacion_padre_id = NULL`
- `es_version_actual = true`
- `fecha_creacion` registra timestamp
- `usuario_responsable` registra el usuario

**Corrección de afirmación (creación de nueva versión):**

La aplicación debe implementar la siguiente lógica:
1. Obtener la versión actual de la afirmación a corregir
2. Insertar una nueva versión con:
   - Número de versión incremental (`version_anterior + 1`)
   - Referencia a la versión anterior (`afirmacion_padre_id`)
   - Flag `es_version_actual = true`
   - Timestamp y usuario responsable
3. Actualizar la versión anterior marcando `es_version_actual = false`

Estas operaciones deben ejecutarse dentro de una transacción para garantizar consistencia.

### Consultas de versión actual

Las consultas de trabajo normal del sistema deben filtrar por versión actual usando el flag `es_version_actual = true`.

Las afirmaciones con evidencia pública para recomendaciones deben además excluir el estado `Sugerido por PREVERIX`.

### Consultas de historial completo

La aplicación debe permitir consultar todas las versiones de una afirmación, ordenadas cronológicamente, siguiendo la cadena de referencias mediante `afirmacion_padre_id`.

### Visualización en interfaz

**Vista de afirmaciones actuales:**
- Mostrar solo registros con `es_version_actual = true`
- Incluir indicador visual si existe historial (ícono o link "Ver historial")

**Vista de historial:**
- Tabla con columnas: Versión | Fecha | Usuario | Cambios | Estado evidencia | Estado vigencia
- Resaltar visualmente la versión actual (ej: fondo verde claro, badge "Actual")
- Versiones históricas en fondo gris claro o con badge "Histórica"
- Mostrar diff de cambios entre versiones: campos modificados resaltados

**Exportación a PDF:**
- Por defecto: exportar solo versiones actuales
- Opción avanzada: "Incluir historial de cambios" para auditoría completa

## Alternativas consideradas y descartadas

### Alternativa 1: Tabla separada AFIRMACION_HISTORIAL
**Descripción:** Mantener AFIRMACION solo con versiones actuales y mover versiones históricas a tabla AFIRMACION_HISTORIAL con estructura idéntica.

**Descartada.** Esta alternativa complica las consultas de historial (requiere UNION de ambas tablas), introduce redundancia de esquema (dos tablas con misma estructura) y dificulta la integridad referencial. El flag `es_version_actual` en la misma tabla es más simple y mantiene todas las versiones en un solo lugar.

### Alternativa 2: Campo JSON de historial en cada afirmación
**Descripción:** Almacenar todas las versiones previas en un campo JSON `historial` dentro del registro actual de AFIRMACION.

**Descartada.** JSON no estructurado dificulta consultas y análisis del historial. No permite indexar versiones históricas ni aplicar restricciones de integridad. La deserialización de JSON para cada consulta de historial es ineficiente.

### Alternativa 3: Soft delete con timestamp de eliminación
**Descripción:** Usar campo `deleted_at` nullable; marcar registros "eliminados" con timestamp pero mantenerlos en BD.

**Descartada.** Soft delete está diseñado para recuperar registros borrados, no para versionado. No captura el concepto de "versión nueva" ni mantiene relación explícita entre versiones mediante `afirmacion_padre_id`. No registra qué usuario realizó cada cambio.

### Alternativa 4: Trigger de BD que registre historial automáticamente al hacer UPDATE
**Descripción:** Implementar trigger BEFORE UPDATE que inserte la versión anterior en tabla de historial antes de sobrescribir.

**Descartada.** Los triggers ocultan lógica de negocio crítica en la base de datos, difícil de probar y mantener. El versionado explícito mediante INSERT + UPDATE en código de aplicación es más transparente y auditable. Los triggers pueden fallar silenciosamente si hay errores de configuración.

### Alternativa 5: Event sourcing completo con log de eventos
**Descripción:** No almacenar estado actual de afirmaciones; solo registrar eventos de creación, modificación y estado. Reconstruir estado actual mediante replay de eventos.

**Descartada.** Event sourcing es excesivamente complejo para el alcance del PMV. Requiere infraestructura de procesamiento de eventos, proyecciones materializadas y lógica de replay. El versionado simple con `es_version_actual` cubre las necesidades de trazabilidad sin introducir complejidad innecesaria.

## Consecuencias

### Positivas

1. **Trazabilidad completa:** Toda la evolución de la investigación queda registrada con timestamps y usuarios responsables, facilitando auditorías y revisión de decisiones.

2. **Recuperación de información:** Si una corrección resulta errónea, se puede consultar el historial para recuperar la versión anterior sin pérdida de información.

3. **Esquema simple:** El uso de un flag booleano `es_version_actual` hace trivial consultar solo las afirmaciones vigentes sin JOINs complejos.

4. **Cadena de versiones explícita:** El campo `afirmacion_padre_id` establece relación explícita entre versiones, permitiendo reconstruir la secuencia de cambios.

5. **No requiere triggers:** La lógica de versionado está en código de aplicación PHP, facilitando pruebas unitarias y debugging.

6. **Cumplimiento de INV-6:** La arquitectura implementa directamente la invariante sin interpretaciones ambiguas.

### Negativas

1. **Filtro obligatorio en consultas:** Toda consulta de trabajo debe incluir `WHERE es_version_actual = true`, aumentando verbosidad y riesgo de olvido del filtro.

2. **Incremento de registros en BD:** Cada corrección duplica el registro. Si una afirmación se corrige N veces, habrá N+1 registros en la tabla.

3. **Complejidad de consultas de historial:** Reconstruir el árbol completo de versiones requiere consultas recursivas (MySQL 8.0+) o múltiples queries.

4. **Consistencia manual:** No hay garantía automática de que se marque `es_version_actual = false` en la versión anterior; errores de código podrían crear múltiples versiones "actuales".

5. **Índices adicionales requeridos:** Para rendimiento adecuado se necesitan índices en `es_version_actual` y `afirmacion_padre_id`, incrementando overhead de escritura.

### Neutras

1. **Espacio de almacenamiento:** El crecimiento de la tabla depende de la frecuencia de correcciones. Para el PMV con un único expediente, el impacto es mínimo. En escalamiento futuro a múltiples clientes, se deberá considerar archivado de versiones antiguas.

2. **Rendimiento de escritura:** Crear nueva versión requiere INSERT + UPDATE (dos operaciones). Comparado con un UPDATE simple es más lento, pero aceptable para operaciones manuales del usuario (no hay escrituras masivas concurrentes).

3. **Complejidad de migraciones:** Cambios futuros en el esquema de AFIRMACION afectarán tanto versiones actuales como históricas, requiriendo migraciones cuidadosas.

## Requisitos e invariantes relacionados

| Requisito/Invariante | Relación | Implementación |
|----------------------|----------|----------------|
| **INV-6** Historial no destructivo | Implementa directamente | Campos `version`, `afirmacion_padre_id`, `es_version_actual` en AFIRMACION |
| **R-06** Separación de fechas y vigencia (criterio 6.6) | Implementa versionado requerido | Lógica de INSERT nueva versión + UPDATE flag de versión anterior |
| **R-06** Separación de fechas y vigencia (criterio 6.7) | Implementa consulta de historial | Consulta de todas las versiones ordenadas cronológicamente |
| **R-01** Bloqueo de afirmación sin evidencia | Protegido en versiones históricas | Cada versión mantiene `fuente_id` NOT NULL; versiones históricas conservan su evidencia original |
| **R-10** Auditoría de matriz de investigación | Usa solo versiones actuales | Auditor filtra por `es_version_actual = true` para evitar contar versiones históricas duplicadas |
| **R-12** Recomendaciones estratégicas | Usa solo versiones actuales | Agente estratega consulta solo versiones actuales excluyendo estado `Sugerido por PREVERIX` |

## Notas de implementación

Los detalles específicos de implementación (código PHP, consultas SQL exactas, índices de base de datos, estrategias de archivado y escalamiento) se definirán durante la fase de desarrollo. Este ADR establece las decisiones arquitectónicas fundamentales del versionado no destructivo que deben respetarse independientemente de la implementación técnica elegida.

**Principios clave a mantener:**
- Crear nueva versión mediante INSERT, nunca UPDATE destructivo
- Usar transacciones para garantizar consistencia entre INSERT y UPDATE del flag
- Filtrar por `es_version_actual = true` en consultas de trabajo normal
- Preservar todas las versiones históricas sin eliminación

## Referencias

- `requirements.md`: Requirement 6 (Separación de fechas y vigencia), criterios 6.6 y 6.7
- `design.md`: Data Models → AFIRMACION entity
- `reglas-preverix.md`: INV-6 (Historial no destructivo)
- `tasks.md`: Tarea 6.6 (versionado), 6.7 (historial), 19.1-19.5 (refinamiento de versionado)

