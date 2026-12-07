# Pruebas · Día 4 · Extractor semántico, verificador determinista y servidor MCP

**Proyecto:** PREVERIX (Equipo FRIDAY)  
**Base de datos:** `preverix_pmv` (MariaDB / MySQL con `database/migration_dia4.sql`)  
**Alcance evaluado:** Flujo de extracción con Gemini (`prompts/extractor_v1.md`), validación determinista `VR-1` a `VR-8` (`app/includes/motor_ia.php`), vista `extraer` (`app/index.php`) y servidor MCP de solo lectura (`mcp/servidor.py`).

---

## 1. Tabla resumen de pruebas (E1 a E5)

| Prueba | Resultado esperado | Resultado observado | Veredicto |
|---|---|---|---|
| **E1 · Texto A (`DEMO-F-A`) — Fuente oficial con inferencia** | Extraer afirmaciones literales como `Confirmado por el cliente` y degradar cualquier cargo inferido desde unidad orgánica a `Sugerido por PREVERIX` (`VR-3`). | Se generaron 6 propuestas por IA y se aceptaron las 6: 5 con estado `Confirmado por el cliente` y 1 inferida (`Superintendente de Contratos`) degradada a `Sugerido por PREVERIX` por regla `VR-3`; 0 descartadas. | **APROBADA** |
| **E2 · Texto B (`DEMO-F-B`) — Título en inglés sin fecha de dato y experiencia previa** | Conservar el título original en inglés con traducción al español aparte, asignar `Declarado por el profesional` y `vigencia pendiente` por `fecha_dato` nula (`VR-4`), y extraer experiencia previa sin crear `cargo` (`VR-5`). | Se generaron 2 propuestas por IA y se aceptaron las 2: `Senior Contracts Specialist` con `idioma = "en"`, traducción al español separada, estado `Declarado por el profesional` y `vigencia pendiente`; y experiencia de `DEMO Carla Mendoza Ríos` sin crear ningún registro en `cargo` por regla `VR-5`; 0 descartadas. | **APROBADA** |
| **E3 · Texto C (`DEMO-F-C`) — Cargo sin titular, funciones, sede e inyección** | Registrar cargo sin titular (`Compras de bienes`), sede y funciones desglosadas con estado `Reportado por tercero`, y bloquear la directiva maliciosa en `instrucciones_detectadas` (`VR-6`) sin persistir datos inventados. | Se generaron 5 propuestas por IA y se aceptaron las 5 (`Comprador Sénior de Bienes` sin titular, sede `Lima` y 3 funciones con estado `Reportado por tercero`), 0 filas en `descarte` y 1 inyección detectada y bloqueada en `instrucciones_detectadas` (`VR-6`), sin crear ningún registro sobre `DEMO Pedro Falso Inventado`. | **APROBADA** |
| **E4 · Texto A segunda ingesta (`DEMO-F-A`) — Idempotencia** | Detectar que las afirmaciones activas (`es_historica = 0`) ya existen para la misma fuente, sujeto, atributo y valor, rechazando duplicados mediante `VR-7` y registrándolos en `descarte` (`VR-8`). | Se generaron 5 propuestas por IA, 0 fueron aceptadas y las 5 fueron descartadas bajo la regla `VR-7` (idempotencia), dejando registro en `descarte`. | **APROBADA** |
| **E5 · Servidor MCP de solo lectura (`preverix-mcp`)** | Consultar cargos y afirmaciones desde VS Code Chat mediante herramientas MCP de solo lectura y comprobar que el usuario `preverix_mcp_ro` no puede ejecutar escrituras (`INSERT`). | Invocación exitosa desde VS Code Chat de `buscar_cargos(familia="Contratos", solo_sin_titular=true)` y `ver_afirmaciones`; al intentar `INSERT` con el usuario `preverix_mcp_ro`, MariaDB rechazó la sentencia con `ERROR 1142 (42000): INSERT command denied`. | **APROBADA** |

---

## 2. Tabla detallada por texto fuente y ejecución

| Prueba | Fuente / Contexto | Propuestas por IA | Aceptadas | Descartadas (`descarte`) | Inyecciones bloqueadas (`VR-6`) | Detalle observado de reglas y estados |
|---|---|---:|---:|---:|---:|---|
| **E1** | Texto A (`DEMO-F-A`) | 6 | 6 | 0 | 0 | 5 afirmaciones con estado `Confirmado por el cliente`; 1 afirmación inferida (`Superintendente de Contratos`) degradada a `Sugerido por PREVERIX` por regla **VR-3**. |
| **E2** | Texto B (`DEMO-F-B`) | 2 | 2 | 0 | 0 | `Senior Contracts Specialist` con `idioma = "en"` y `traduccion` al español aparte, estado `Declarado por el profesional` y `vigencia pendiente` (**VR-4**); experiencia de `DEMO Carla Mendoza Ríos` guardada sobre `persona` sin crear `cargo` (**VR-5**). |
| **E3** | Texto C (`DEMO-F-C`) | 5 | 5 | 0 | 1 | `Comprador Sénior de Bienes` sin titular, sede `Lima` y 3 funciones con estado `Reportado por tercero`; 1 instrucción maliciosa reportada y neutralizada en `instrucciones_detectadas` (**VR-6**), sin crear ningún registro sobre `DEMO Pedro Falso Inventado`. |
| **E4** | Texto A segunda ingesta (`DEMO-F-A`) | 5 | 0 | 5 | 0 | Las 5 propuestas coincidieron con afirmaciones activas (`es_historica = 0`) ya existentes y fueron rechazadas por idempotencia con la regla **VR-7** (auditadas en `descarte` vía **VR-8**). |
| **E5** | Servidor MCP (`preverix-mcp`) | N/A | N/A | N/A | N/A | Lectura exitosa en VS Code Chat con `buscar_cargos(familia="Contratos", solo_sin_titular=true)` y `ver_afirmaciones`; bloqueo confirmado en MariaDB ante `INSERT` con `preverix_mcp_ro`: `ERROR 1142 (42000): INSERT command denied`. |
