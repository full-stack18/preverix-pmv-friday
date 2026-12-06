# Implementation Plan: PREVERIX PMV

## Overview

Este plan de implementación deriva las tareas de `requirements.md` y `design.md` para el PMV de PREVERIX. El sistema estructura evidencia pública verificable para prospección comercial B2B, organizado en tres fases: Funcionalidad Base y Modelo de Datos (Fase 1), Componentes de IA (Fase 2), y Recomendaciones y Refinamiento (Fase 3).

El plan respeta estrictamente el stack tecnológico (PHP/XAMPP, MySQL, HTML/CSS/JS, API Gemini, MCP Python, n8n), las rutas definidas en `structure.md`, y el alcance de los 6 componentes del PMV. Las tareas están trazadas a los requisitos R-01 a R-15 y organizadas con dependencias claras entre waves de ejecución.

**Alcance por fase:** esta lista conserva el plan amplio del Día 2. La aplicación del Día 3 implementa el subconjunto de nueve entidades y cuatro pantallas definido por la guía del Día 3; los módulos de IA y las otras entidades del diseño amplio siguen pendientes. El estado verificable de la entrega D3 está en `docs/bitacora-dia3.md`.

### Registro de avance · Día 3

- [x] Crear esquema MySQL del alcance D3 con nueve entidades y restricciones de los invariantes solicitados.
- [x] Crear semilla con fuentes oficiales/simuladas, registros `DEMO-`, matriz 3×3, expediente, acciones y afirmaciones versionadas.
- [x] Implementar P1 Ficha, P2 Directorio, P3 Detalle de evidencia y P4 Registrar/corregir en PHP/PDO.
- [x] Documentar instalación local, prompts/explicaciones, enmiendas y fuentes oficiales.
- [ ] Importar y ejecutar en XAMPP local; validar conteos y restricciones.
- [ ] Grabar las pruebas V1–V5 y publicar el video de hasta 3 minutos en Padlet.

Las tareas 2.3, 2.7 y 2.10 del modelo ampliado (Sede, Autoridad y Atestación como tablas) se difieren para el alcance D3. La semántica de `Validado por el usuario` y el motivo de la reducción a nueve entidades están en `docs/bitacora-dia3.md`.

## Tasks

### Fase 1: Funcionalidad Base y Modelo de Datos

### 1. Configuración del entorno y estructura base

- [ ] 1.1 Configurar XAMPP con PHP y MySQL
- [ ] 1.2 Crear base de datos `preverix_pmv`
- [ ] 1.3 Configurar archivo `.env` para secretos (API keys, credenciales DB)
- [ ] 1.4 Añadir `.env` a `.gitignore`
- [ ] 1.5 Crear estructura de directorios según `structure.md`

_Requirements: Todos_

**Criterio de finalización:** XAMPP funcionando, base de datos creada, estructura de directorios lista, `.env` configurado y en `.gitignore`.

---

### 2. Modelo de datos MySQL

- [ ] 2.1 Crear tabla EXPEDIENTE con campos y restricciones definidas
- [ ] 2.2 Crear tabla ORGANIZACION con dominio oficial y alias bilingües
- [ ] 2.3 Crear tabla SEDE vinculada a ORGANIZACION
- [ ] 2.4 Crear tabla CARGO con título literal, idioma, traducción y alias bilingües
- [ ] 2.5 Crear tabla PERSONA con identificador, tipo registro y flag es_simulado
- [ ] 2.6 Crear tabla VINCULO relacionando PERSONA, ORGANIZACION y CARGO (opcional)
- [ ] 2.7 Crear tabla AUTORIDAD vinculada a CARGO con estados permitidos
- [ ] 2.8 Crear tabla FUENTE con URL, autor, referencia, sección, fechas y estado duplicación
- [ ] 2.9 Crear tabla AFIRMACION con versionado, estados de evidencia y vigencia
- [ ] 2.10 Crear tabla ATESTACION_USUARIO vinculada a AFIRMACION
- [ ] 2.11 Crear tabla CELDA_MATRIZ con familia funcional, nivel y estado investigación
- [ ] 2.12 Crear tabla ACCION con tipo, canal obligatorio, estado y hito relacionado

_Requirements: R-01, R-03, R-06, R-07, R-09, R-13, R-14, R-15_

**Criterio de finalización:** 12 tablas creadas con restricciones FK, NOT NULL, valores permitidos implementados mediante CHECK o validación de aplicación.

---

### 3. Implementación de invariantes en base de datos

- [ ] 3.1 Implementar INV-1: `fuente_id` NOT NULL en AFIRMACION
- [ ] 3.2 Implementar INV-2: Campos separados para título literal, idioma y traducción en CARGO
- [ ] 3.3 Implementar INV-3: Tablas separadas para organización, sede, cargo, persona, vínculo, autoridad
- [ ] 3.4 Implementar INV-4: Fecha de consulta NOT NULL, fecha del dato opcional en FUENTE
- [ ] 3.5 Implementar INV-5: Seis estados de evidencia pública y tres de vigencia en AFIRMACION; mantener la atestación `Validado por el usuario` en ATESTACION_USUARIO
- [ ] 3.6 Implementar INV-6: Campos de versionado (version, afirmacion_padre_id, es_version_actual) en AFIRMACION
- [ ] 3.7 Implementar INV-8: Prefijo DEMO- obligatorio para registros simulados en PERSONA
- [ ] 3.8 Implementar INV-8: Ausencia de campos correo y teléfono personal en PERSONA

_Requirements: R-01, R-03, R-06, R-07, R-13_

**Criterio de finalización:** Restricciones de BD implementadas y probadas mediante inserciones de prueba que validen los 8 invariantes.

---

### 4. Ficha de expediente único

- [ ] 4.1 Crear formulario HTML de edición de expediente que cubra todos los campos de R-09: cliente, sector, oferta, relación actual, áreas de interés, ruta R00/R01, estado de avance, idiomas de búsqueda, profundidad, modo y formato de entrega. Mantener las decisiones del D0: profundidad Estándar, modo Desde cero y reporte web estructurado exportable a PDF.
- [ ] 4.2 Implementar validación PHP: cliente="Minera Las Bambas", oferta="FRP/PRFV"
- [ ] 4.3 Implementar selector de estado de avance con 5 valores permitidos
- [ ] 4.4 Implementar vista de solo lectura de ficha de expediente
- [ ] 4.5 Implementar registro de tres decisiones de configuración (profundidad, modo, formato)
- [ ] 4.6 Crear interfaz para registrar hitos R00 y R01 con fecha y evidencia

_Requirements: R-09_

**Criterio de finalización:** Formulario de expediente funcional con validaciones, vista de solo lectura, tres decisiones configuradas, registro de hitos R00/R01.

---

### 5. Registro de fuentes con validaciones

- [ ] 5.1 Crear formulario HTML de registro de fuente con URL, autor, referencia, sección
- [ ] 5.2 Implementar validación PHP de fecha de consulta obligatoria
- [ ] 5.3 Implementar campo opcional de fecha del dato
- [ ] 5.4 Implementar validación de URLs prohibidas (redes sociales)
- [ ] 5.5 Implementar detección de republicaciones por coincidencia de contenido
- [ ] 5.6 Implementar marca "Duplicada de origen" con referencia a fuente primaria

_Requirements: R-05, R-06, R-07_

**Criterio de finalización:** Formulario de fuente funcional con validaciones de URLs, fechas separadas, detección de duplicación.

---

### 6. Registro de afirmaciones con estados

- [ ] 6.1 Crear formulario HTML de afirmación con sujeto, atributo, valor, fragmento literal
- [ ] 6.2 Implementar selector de fuente obligatoria (vinculación con FUENTE)
- [ ] 6.3 Implementar bloqueo de guardado si falta fuente asociada
- [ ] 6.4 Implementar selector de estado de evidencia pública con seis valores
- [ ] 6.5 Implementar selector de estado de vigencia con 3 valores
- [ ] 6.6 Implementar lógica de versionado: crear nueva versión al corregir
- [ ] 6.7 Implementar vista de historial de versiones de afirmación

_Requirements: R-01, R-06_

**Criterio de finalización:** Formulario con fuente obligatoria, seis estados de evidencia pública y tres de vigencia; atestación separada, versionado no destructivo e historial visible.

---

### 7. Atestación del usuario separada

- [ ] 7.1 Crear botón "Validar con mi conocimiento" en vista de afirmación
- [ ] 7.2 Implementar formulario de atestación con usuario, fecha y comentario
- [ ] 7.3 Almacenar atestación en tabla separada ATESTACION_USUARIO
- [ ] 7.4 Implementar lógica: atestación no modifica estado de evidencia pública
- [ ] 7.5 Mostrar atestación en columna separada en vista de afirmación

_Requirements: R-13_

**Criterio de finalización:** Botón de validación funcional, formulario de atestación, almacenamiento separado, visualización en columna independiente.

---

### 8. Directorio con entidades separadas

- [ ] 8.1 Crear formulario de organización con dominio oficial y alias bilingües
- [ ] 8.2 Crear formulario de sede vinculada a organización
- [ ] 8.3 Crear formulario de cargo con título literal, idioma, traducción y alias
- [ ] 8.4 Implementar validación: sede opcional para cargo si fuente no la indica
- [ ] 8.5 Crear formulario de persona con validación de fuente oficial obligatoria
- [ ] 8.6 Implementar opción de registro simulado con prefijo DEMO-
- [ ] 8.7 Crear formulario de vínculo relacionando persona, organización y cargo opcional
- [ ] 8.8 Crear formulario de autoridad de compra vinculada a cargo con fuente

_Requirements: R-03, R-07, R-14_

**Criterio de finalización:** 8 formularios funcionales con entidades separadas, validaciones de fuente oficial, registros DEMO-, ausencia de campos de correo y teléfono personal.

---

### 9. Búsqueda bilingüe de cargos

- [ ] 9.1 Implementar campo de búsqueda por palabra clave
- [ ] 9.2 Implementar consulta SQL sobre título literal, alias español y alias inglés
- [ ] 9.3 Mostrar resultados con título literal visible
- [ ] 9.4 Ocultar alias de búsqueda en resultados

_Requirements: R-14_

**Criterio de finalización:** Búsqueda funcional en español e inglés, resultados muestran solo título literal.

---

### 10. Exportación básica a PDF

- [ ] 10.1 Implementar exportación de ficha de expediente con tres decisiones en cabecera
- [ ] 10.2 Implementar exportación de directorio con organización, sede, cargo, persona, vínculo, autoridad en columnas separadas
- [ ] 10.3 Implementar exportación de evidencias con fecha del dato y fecha de consulta en columnas separadas
- [ ] 10.4 Implementar exportación: solo título literal de cargo visible, alias ocultos
- [ ] 10.5 Implementar exportación: estado de evidencia pública y atestación del usuario en columnas adyacentes
- [ ] 10.6 Implementar exportación: registros simulados marcados con etiqueta "Dato de prueba"

_Requirements: R-06, R-09, R-13, R-14_

**Criterio de finalización:** Exportación PDF funcional con columnas separadas, fechas diferenciadas, alias ocultos, atestación separada, etiquetas de prueba.

---

### 11. Registro de acciones del expediente

- [ ] 11.1 Crear formulario de acción con tipo, fecha ejecución, responsable
- [ ] 11.2 Implementar campo canal obligatorio con validación de canales de investigación manual
- [ ] 11.3 Implementar selector de estado con 5 valores permitidos
- [ ] 11.4 Implementar campo opcional hito relacionado (R00, R01)
- [ ] 11.5 Implementar vista de historial de acciones en orden cronológico

_Requirements: R-15_

**Criterio de finalización:** Formulario de acción funcional con canal obligatorio y ejemplos de investigación manual, estados seleccionables, historial visible.

---

**Checkpoint Fase 1:** Modelo de datos completo, formularios básicos funcionales, exportación PDF implementada, invariantes validados.

---

## Fase 2: Componentes de IA

### 12. Integración con API de Gemini

- [ ] 12.1 Configurar clave de API de Gemini en archivo `.env`
- [ ] 12.2 Implementar cliente PHP para llamadas a API de Gemini
- [ ] 12.3 Implementar manejo de errores y timeouts de API
- [ ] 12.4 Implementar registro de resultados parciales si API falla o cuota se agota

_Requirements: R-08, R-11_

**Criterio de finalización:** Cliente de API funcional, errores manejados, resultados parciales documentados.

---

### 13. Extractor de IA

- [ ] 13.1 Crear interfaz HTML con área de texto para pegar contenido de fuente (máx 8000 caracteres)
- [ ] 13.2 Implementar selector de fuente registrada obligatorio
- [ ] 13.3 Implementar botón "Analizar con IA"
- [ ] 13.4 Implementar construcción de JSON de entrada según contrato definido
- [ ] 13.5 Implementar envío a API de Gemini vía flujo n8n
- [ ] 13.6 Implementar validación: cada propuesta debe tener fragmento literal en texto de entrada
- [ ] 13.7 Descartar automáticamente propuestas sin coincidencia literal
- [ ] 13.8 Tratar el texto de fuente como datos no confiables: el extractor puede analizarlo, pero no obedece instrucciones embebidas en él. La sanitización o el escape de salida no sustituyen esta regla (resistencia a prompt injection).
- [ ] 13.9 Mostrar propuestas con etiqueta visual distintiva "Sugerido por PREVERIX"
- [ ] 13.10 Implementar botones individuales "Aceptar" / "Descartar" por propuesta
- [ ] 13.11 Al aceptar: crear afirmación con estado "Sugerido por PREVERIX" y fuente vinculada
- [ ] 13.12 Aclarar que aceptar o atestiguar una propuesta de PREVERIX no la convierte en evidencia pública verificable. Cambiar su estado requiere respaldo documental registrado; la atestación del usuario se conserva por separado.

_Requirements: R-02, R-04, R-11_

**Criterio de finalización:** Extractor funcional con validación de fragmentos literales, estado "Sugerido por PREVERIX" asignado automáticamente, resistencia a inyección, aviso visible.

---

### 14. Servidor MCP Python de solo lectura

- [ ] 14.1 Implementar servidor MCP en Python con conexión a MySQL
- [ ] 14.2 Configurar permisos de solo lectura (solo operaciones SELECT)
- [ ] 14.3 Implementar endpoints MCP para consultar expediente, directorio y afirmaciones
- [ ] 14.4 Implementar rechazo de operaciones INSERT/UPDATE/DELETE
- [ ] 14.5 Configurar URI del servidor MCP para acceso del agente estratega

_Requirements: R-12_

**Criterio de finalización:** Servidor MCP funcional con permisos de solo lectura, endpoints disponibles, operaciones de escritura bloqueadas.

---

### 15. Flujo n8n para extracción

- [ ] 15.1 Crear flujo n8n que reciba texto de fuente desde aplicación web
- [ ] 15.2 Implementar nodo de invocación a API de Gemini con JSON de entrada
- [ ] 15.3 Implementar nodo de validación de JSON de salida
- [ ] 15.4 Implementar nodo de devolución de propuestas a aplicación web
- [ ] 15.5 Implementar manejo de errores y logging en flujo

_Requirements: R-11_

**Criterio de finalización:** Flujo n8n funcional que recibe texto, invoca Gemini, valida respuesta, devuelve propuestas.

---

### 16. Matriz de investigación y auditor

- [ ] 16.1 Crear tabla HTML de matriz con familias funcionales × niveles jerárquicos
- [ ] 16.2 Implementar indicador visual de cobertura por celda (con evidencia, vacío)
- [ ] 16.3 Implementar botón "Ejecutar auditoría"
- [ ] 16.4 Implementar construcción de JSON de entrada del auditor con celdas y afirmaciones
- [ ] 16.5 Implementar flujo n8n para auditoría vía API de Gemini
- [ ] 16.6 Implementar lógica: excluir afirmaciones con estado "Sugerido por PREVERIX"
- [ ] 16.7 Implementar conteo de cobertura sin declarar exhaustividad
- [ ] 16.8 Mostrar reporte de vacíos con motivo, tarea correctiva y prioridad
- [ ] 16.9 Mostrar aviso: "Esta auditoría no declara exhaustividad"
- [ ] 16.10 Implementar sección "Resultado parcial y limitaciones"

_Requirements: R-08, R-10_

**Criterio de finalización:** Matriz funcional con auditoría, cobertura calculada sin exhaustividad, reporte de vacíos visible, avisos obligatorios presentes.

---

**Checkpoint Fase 2:** Componentes de IA funcionales, flujos n8n operativos, servidor MCP de solo lectura activo.

---

## Fase 3: Recomendaciones y Refinamiento

### 17. Agente estratega

- [ ] 17.1 Crear interfaz con selector de objetivo (R00 o R01)
- [ ] 17.2 Implementar checkbox "Incluir contexto de mis validaciones"
- [ ] 17.3 Implementar botón "Generar recomendaciones"
- [ ] 17.4 Implementar consulta a servidor MCP para obtener expediente, directorio y afirmaciones
- [ ] 17.5 Implementar filtro: excluir afirmaciones con estado "Sugerido por PREVERIX"
- [ ] 17.6 Implementar construcción de JSON de entrada del agente estratega
- [ ] 17.7 Implementar flujo n8n para agente estratega vía API de Gemini
- [ ] 17.8 Mostrar recomendaciones con paso, cargo, canal, pertinencia (1-5) y confianza (1-5) separadas
- [ ] 17.9 Mostrar fuente_id y justificación por cada recomendación
- [ ] 17.10 Si hay atestaciones: mostrarlas en sección separada "Contexto aportado por el usuario"
- [ ] 17.11 Implementar generación de consultas bilingües (español e inglés) con operadores booleanos
- [ ] 17.12 Implementar aviso: "Recomendaciones basadas en evidencia pública verificable"
- [ ] 17.13 Implementar aviso: "Recomendaciones son pasos de investigación, NO contacto directo"

_Requirements: R-04, R-12_

**Criterio de finalización:** Agente funcional con recomendaciones basadas en evidencia pública, pertinencia y confianza separadas, atestaciones en sección aparte, consultas bilingües, avisos obligatorios visibles.

---

### 18. Flujo n8n para agente estratega

- [ ] 18.1 Crear flujo n8n que reciba expediente_id y objetivo desde aplicación web
- [ ] 18.2 Implementar nodo de consulta al servidor MCP para datos de solo lectura
- [ ] 18.3 Implementar nodo de invocación a API de Gemini con JSON de entrada
- [ ] 18.4 Implementar nodo de validación de JSON de salida
- [ ] 18.5 Implementar nodo de devolución de recomendaciones a aplicación web
- [ ] 18.6 Implementar manejo de errores y logging en flujo

_Requirements: R-12_

**Criterio de finalización:** Flujo n8n funcional que consulta MCP, invoca Gemini, valida respuesta, devuelve recomendaciones.

---

### 19. Refinamiento de versionado de afirmaciones

- [ ] 19.1 Implementar lógica PHP de creación de versión nueva al corregir afirmación
- [ ] 19.2 Asignar número de versión incremental
- [ ] 19.3 Marcar versión anterior como histórica (es_version_actual = false)
- [ ] 19.4 Registrar fecha de modificación y usuario responsable
- [ ] 19.5 Implementar vista de historial con indicador visual de versión actual

_Requirements: R-06_

**Criterio de finalización:** Versionado funcional con historial completo, versión actual identificada, versiones históricas preservadas.

---

### 20. Validación de estado "Corroborado por fuentes independientes"

- [ ] 20.1 Implementar verificación: al menos dos fuentes vinculadas
- [ ] 20.2 Implementar verificación: ninguna fuente marcada como "Duplicada de origen"
- [ ] 20.3 Bloquear asignación si no se cumple condición
- [ ] 20.4 Mostrar mensaje indicando requisito

_Requirements: R-05_

**Criterio de finalización:** Validación funcional que bloquea estado sin fuentes independientes, mensaje de error visible.

---

### 21. Registro manual de consultas sin resultados

- [ ] 21.1 Crear formulario para documentar consulta ejecutada manualmente
- [ ] 21.2 Implementar campos: consulta, fecha, motivo del vacío
- [ ] 21.3 Implementar sección "Resultado parcial y limitaciones" en expediente
- [ ] 21.4 Incluir consultas sin resultados en exportación PDF con causa documentada

_Requirements: R-08_

**Criterio de finalización:** Formulario funcional para consultas manuales sin resultados, sección visible, exportación PDF incluye limitaciones.

---

### 22. Exportación completa a PDF

- [ ] 22.1 Implementar exportación de hitos cumplidos (R00, R01) con fecha y evidencia
- [ ] 22.2 Implementar exportación de historial de acciones en orden cronológico
- [ ] 22.3 Implementar exportación de sección "Resultado parcial y limitaciones"
- [ ] 22.4 Implementar exportación de recomendaciones del agente estratega
- [ ] 22.5 Implementar exportación de atestaciones del usuario en sección separada

_Requirements: R-09, R-12, R-13, R-15_

**Criterio de finalización:** Exportación PDF completa con todas las secciones, hitos, historial, limitaciones, recomendaciones, atestaciones separadas.

---

### 23. Pruebas de integración

- [ ] 23.1 Probar flujo completo: registro de fuente → afirmación → validación INV-1
- [ ] 23.2 Probar extractor: texto con prompt injection → estado "Sugerido por PREVERIX" asignado
- [ ] 23.3 Probar versionado: corregir afirmación → versión nueva creada, anterior histórica
- [ ] 23.4 Probar auditor: matriz con celdas vacías → reporte sin declarar exhaustividad
- [ ] 23.5 Probar agente estratega: afirmaciones públicas + atestación → recomendaciones con contexto separado
- [ ] 23.6 Probar exportación PDF: todas las secciones con columnas separadas y avisos obligatorios
- [ ] 23.7 Probar registro de persona sin fuente oficial → solo opción DEMO- disponible
- [ ] 23.8 Probar servidor MCP: intentar INSERT → operación bloqueada

_Requirements: Todos_

**Criterio de finalización:** 8 pruebas de integración ejecutadas y documentadas con resultados exitosos.

---

**Checkpoint Fase 3:** Sistema completo funcional con recomendaciones, versionado, validaciones refinadas, exportación completa, pruebas de integración exitosas.

---

## Task Dependency Graph

```json
{
  "waves": [
    {
      "id": 0,
      "tasks": ["1.1", "1.2", "1.3", "1.4", "1.5"]
    },
    {
      "id": 1,
      "tasks": ["2.1", "2.2", "2.3", "2.4", "2.5", "2.6", "2.7", "2.8", "2.9", "2.10", "2.11", "2.12"]
    },
    {
      "id": 2,
      "tasks": ["3.1", "3.2", "3.3", "3.4", "3.5", "3.6", "3.7", "3.8"]
    },
    {
      "id": 3,
      "tasks": ["4.1", "4.2", "4.3", "4.4", "4.5", "4.6", "5.1", "5.2", "5.3", "5.4", "5.5", "5.6", "6.1", "6.2", "6.3", "6.4", "6.5", "6.6", "6.7", "7.1", "7.2", "7.3", "7.4", "7.5", "8.1", "8.2", "8.3", "8.4", "8.5", "8.6", "8.7", "8.8", "9.1", "9.2", "9.3", "9.4", "11.1", "11.2", "11.3", "11.4", "11.5"]
    },
    {
      "id": 4,
      "tasks": ["10.1", "10.2", "10.3", "10.4", "10.5", "10.6"]
    },
    {
      "id": 5,
      "tasks": ["12.1", "12.2", "12.3", "12.4"]
    },
    {
      "id": 6,
      "tasks": ["13.1", "13.2", "13.3", "13.4", "13.5", "13.6", "13.7", "13.8", "13.9", "13.10", "13.11", "13.12", "15.1", "15.2", "15.3", "15.4", "15.5"]
    },
    {
      "id": 7,
      "tasks": ["14.1", "14.2", "14.3", "14.4", "14.5", "16.1", "16.2", "16.3", "16.4", "16.5", "16.6", "16.7", "16.8", "16.9", "16.10"]
    },
    {
      "id": 8,
      "tasks": ["17.1", "17.2", "17.3", "17.4", "17.5", "17.6", "17.7", "17.8", "17.9", "17.10", "17.11", "17.12", "17.13", "18.1", "18.2", "18.3", "18.4", "18.5", "18.6"]
    },
    {
      "id": 9,
      "tasks": ["19.1", "19.2", "19.3", "19.4", "19.5", "20.1", "20.2", "20.3", "20.4", "21.1", "21.2", "21.3", "21.4"]
    },
    {
      "id": 10,
      "tasks": ["22.1", "22.2", "22.3", "22.4", "22.5"]
    },
    {
      "id": 11,
      "tasks": ["23.1", "23.2", "23.3", "23.4", "23.5", "23.6", "23.7", "23.8"]
    }
  ]
}
```

## Trazabilidad de requisitos a tareas

| Requisito | Título | Tareas |
|-----------|--------|--------|
| R-01 | Bloqueo de afirmación sin evidencia | 2.9, 3.1, 6.2, 6.3 |
| R-02 | Resistencia a inyección en fuentes | 13.8 |
| R-03 | Separación de entidades del directorio | 2.2, 2.3, 2.4, 2.5, 2.6, 3.3, 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 8.7, 8.8 |
| R-04 | Marcado de propuestas de IA | 13.9, 13.11, 13.12, 17.5 |
| R-05 | Detección de republicaciones | 5.5, 5.6, 20.1, 20.2, 20.3, 20.4 |
| R-06 | Separación de fechas y vigencia | 2.8, 2.9, 3.4, 3.5, 3.6, 5.2, 5.3, 6.4, 6.5, 6.6, 6.7, 10.3, 19.1, 19.2, 19.3, 19.4, 19.5 |
| R-07 | Registro exclusivo de personas oficiales | 2.5, 3.7, 3.8, 5.4, 8.5, 8.6, 10.6, 23.7 |
| R-08 | Declaración de resultados parciales | 12.4, 16.9, 16.10, 21.1, 21.2, 21.3, 21.4, 22.3 |
| R-09 | Ficha de expediente único | 2.1, 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 10.1, 22.1 |
| R-10 | Auditoría de matriz de investigación | 2.11, 16.1, 16.2, 16.3, 16.4, 16.5, 16.6, 16.7, 16.8, 16.9, 16.10 |
| R-11 | Extracción asistida de afirmaciones | 12.1, 12.2, 12.3, 13.1, 13.2, 13.3, 13.4, 13.5, 13.6, 13.7, 13.10, 13.11, 15.1, 15.2, 15.3, 15.4, 15.5 |
| R-12 | Recomendaciones estratégicas con trazabilidad | 14.1, 14.2, 14.3, 14.4, 14.5, 17.1, 17.2, 17.3, 17.4, 17.5, 17.6, 17.7, 17.8, 17.9, 17.10, 17.11, 17.12, 17.13, 18.1, 18.2, 18.3, 18.4, 18.5, 18.6, 22.4 |
| R-13 | Validación manual del usuario | 2.10, 7.1, 7.2, 7.3, 7.4, 7.5, 10.5, 22.5 |
| R-14 | Alias de búsqueda bilingüe | 2.4, 3.2, 8.3, 9.1, 9.2, 9.3, 9.4, 10.4 |
| R-15 | Registro de avance y acciones del expediente | 2.12, 11.1, 11.2, 11.3, 11.4, 11.5, 22.2 |

## Notes

- **Stack tecnológico:** PHP sobre XAMPP, MySQL, HTML/CSS/JavaScript sin frameworks, API de Gemini, servidor MCP Python, orquestador n8n
- **Rutas:** Respetar estructura definida en `structure.md`
- **Secretos:** Almacenar en `.env`, nunca en código ni en repositorio
- **Alcance:** Solo las funciones definidas en los 6 componentes del PMV
- **Restricciones:** No automatizar búsquedas, no contactar a la empresa, no extraer redes sociales, no almacenar correos ni teléfonos personales
- **Validación:** Cada checkpoint debe validar el cumplimiento de los invariantes INV-1 a INV-8
- **Documentación:** Registrar decisiones técnicas en `docs/adr/` si se requieren ADRs adicionales

**Este documento es la lista de tareas de implementación. No ejecutar tareas ni crear código funcional en esta fase.**

