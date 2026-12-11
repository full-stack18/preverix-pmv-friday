# Ficha de Gobernanza, Privacidad y Gestión de Riesgos · PREVERIX PMV v1.0

**Equipo:** FRIDAY (Chaupin Sota Juan, único integrante y responsable total) · **Versión:** PMV v1.0 · **Fecha:** 2026-12-09

---

## Bloque A. Finalidad y usuarios

- **Finalidad:** PREVERIX estructura evidencia documental pública y verificable para apoyar la preparación comercial B2B de productos industriales (**FRP/PRFV: rejillas, plataformas y tuberías**) frente a **Minera Las Bambas**, permitiendo identificar cargos y canales oficiales pertinentes para alcanzar una primera solicitud de cotización (**R00 → R01**).
- **Usuarios previstos:** Ejecutivos comerciales B2B, analistas de preventa y supervisores comerciales que planifican y auditan la prospección.
- **Decisiones que apoya:** Priorización de áreas funcionales en la matriz `3 × 3`, identificación de vacíos de investigación documental y selección de pasos de verificación o preparación previos al primer contacto oficial.
- **Qué NO hace explícitamente:** No garantiza ventas ni solicitudes de cotización, no negocia ni cierra contratos, no ejecuta rastreo masivo automático en internet y no envía mensajes ni contacta automáticamente a ninguna persona o empresa.

---

## Bloque B. Datos personales

- **Datos almacenados en el PMV:** La tabla `persona` conserva únicamente identificador (`codigo`) y `nombre_completo`, vinculados mediante `vinculo` y `afirmacion` a un cargo y su estado de evidencia y vigencia (`database/schema.sql`). Por diseño (**INV-8**), no existen columnas de DNI, correo electrónico personal ni teléfono personal.
- **Uso de registros simulados:** En el PMV actual todos los registros individuales y cargos de demostración corresponden a identidades ficticias identificadas con prefijo obligatorio `DEMO-` (`DEMO-CAR-...`, `DEMO-PER-...`), salvo los datos institucionales públicos de la organización tomados de fuentes oficiales de Minera Las Bambas.
- **Requisitos ante datos personales reales (Ley N.° 29733 — Protección de Datos Personales en el Perú):** Si el sistema pasara a registrar datos de personas reales fuera de fuentes públicas oficiales de acceso irrestricto, sería exigible: (1) finalidad determinada y lícita de prospección corporativa; (2) consentimiento informado o base legal aplicable al tratamiento; (3) minimización estricta (limitar el registro al cargo funcional y canal corporativo público); (4) medidas técnicas y organizativas de seguridad (cifrado en tránsito y reposo, control de acceso por roles); y (5) procedimientos operativos para atender derechos de acceso, rectificación, cancelación y oposición del titular.

---

## Bloque C. Uso responsable de la IA

PREVERIX separa estrictamente la **inferencia probabilística** de la **decisión determinista** y la **decisión humana**:

| Capa | Qué hace | Dónde opera en PREVERIX |
|---|---|---|
| **IA generativa (probabilística)** | Propone afirmaciones atómicas desde texto pegado, sintetiza contexto estratégico en lectura y redacta resúmenes ejecutivos de vacíos. | `app/includes/motor_ia.php` (`prompts/extractor_v1.md`), Agente Estratega vía `mcp/servidor.py` (`prompts/estratega_v1.md`) y resumen en `n8n/flujo_auditoria.json`. |
| **Código determinista (sin LLM)** | Valida esquemas JSON, exige literalidad exacta en fuente, degrada inferencias, clasifica la matriz `3 × 3`, verifica citas/ortogonalidad y bloquea inyecciones, PII (correos/celulares) o canales prohibidos. | Reglas `VR-1`..`VR-9` en `app/includes/motor_ia.php`, `AuditorVaciosPreverix` (`app/includes/auditor.php`) y `ValidadorPlanR01` (`app/includes/plan_r01.php`). |
| **Persona (supervisión humana)** | Consulta manualmente fuentes públicas, valida correcciones de versiones, aprueba y guarda pasos en `accion_r01` y ejecuta cualquier gestión comercial externa. | Pantallas `P1`–`P8` de `app/index.php` y flujo en dos pasos (`validate_plan_r01` → `save_plan_r01`). |

Este esquema de **supervisión humana obligatoria, trazabilidad a fuentes y transparencia sobre limitaciones** responde al enfoque de promoción del uso responsable de la inteligencia artificial en el Perú (**Ley N.° 31814**), manteniendo el control humano en toda decisión comercial.

---

## Bloque D. Matriz de riesgos

| # | Riesgo | Probabilidad | Impacto | Control implementado en el PMV |
|---|---|---|---|---|
| **1** | Alucinación de citas, cargos o vínculos no respaldados por la fuente | Media | Alto | `VR-1` y `VR-2` (`vr1_validarEsquema()`, `vr2_verificarLiteralidad()`) en `app/includes/motor_ia.php` descartan toda propuesta cuyo `texto_literal` no exista literalmente en la fuente y registran el rechazo en `descarte` (`VR-8`). |
| **2** | Dato desactualizado o cargo rotado tratado como vigente | Alta | Medio | Separación ortogonal entre `pertinencia` y `confianza`/`estado_vigencia` (`ValidadorPlanR01::validarOrtogonalidadConfianza()`), historial inmutable de versiones (`INV-6` y trigger `trg_afirmacion_no_editar_contenido`) y clasificación diferenciada (`vigencia pendiente`, `Evidencia parcial`) en `app/includes/auditor.php`. |
| **3** | Inyección de instrucciones (*prompt injection*) en textos de fuentes externas | Media | Alto | Tratamiento del texto como dato no confiable (`INV-7`), detección determinista `detectarInyeccionEnTexto()` + `vr6_esInstruccionIncrustada()`, tope de estado `Reportado por tercero` para fuentes externas (`vr3_vr4_calcularEstados()`) y pruebas `ATQ-1`..`ATQ-5` (`tests/SeguridadResilienciaTest.php`). |
| **4** | Sesgo hacia cargos mediáticos o canales informales/personales | Media | Medio | Matriz fija `3 × 3` en `app/includes/auditor.php` que visibiliza vacíos por familia y nivel sin declarar exhaustividad, más `ValidadorPlanR01::validarCanalPermitido()` que bloquea WhatsApp, redes sociales y contactos personales priorizando canales oficiales (`AFI-OFF-003`). |
| **5** | Indisponibilidad, cuota agotada o latencia del proveedor Gemini API | Media | Bajo | Desacoplamiento total del núcleo CRUD (`P1`–`P4`), del `AuditorVaciosPreverix` `3 × 3` y de `ValidadorPlanR01` respecto a Gemini, con manejo controlado de errores HTTP/cURL en `motor_ia.php` sin interrumpir el registro manual. |
| **6** | Captura o filtración de PII / datos personales de contacto (correos o celulares) desde fuentes externas | Alta | Alto | Ausencia de columnas personales en `database/schema.sql` (`INV-8`), bloqueo determinista **`VR-9`** (`MotorIAPreverix::vr9_validarSinContactoPersonal()` en `verificarExtraccion()` y `verificarYGuardar()`) con auditoría en `descarte`, verificado en `VerificadorTest::testVr9BloqueaCorreoYCelularPersonalExf0036` y la fuente `DEMO-F-EXF-0036`. |

---

## Bloque D2. Política de gestión y rotación de secretos y credenciales

1. **Separación fuera del repositorio Git:** `GEMINI_API_KEY` y las credenciales de base de datos residen exclusivamente en `.env` (local), `app/config.php` (local) y `htdocs/config.php` (InfinityFree), todos excluidos mediante `.gitignore` y `app/.gitignore`. El historial Git mantiene 0 coincidencias de claves `AIza...` (`git log --all -p -S "AIza"`).
2. **Rotación periódica y ante incidentes:** `GEMINI_API_KEY` y la contraseña de `'preverix_mcp_ro'@'localhost'` deben rotarse cada 90 días o de inmediato ante cualquier sospecha de exposición en logs, capturas de pantalla o historial. Tras rotar en Google AI Studio o MariaDB, se actualiza `.env` / `htdocs/config.php` y se revoca la credencial anterior antes de reiniciar los servicios locales.
3. **Endurecimiento pendiente en scripts SQL de migración:** `database/migration_dia4.sql` y `database/migration_dia5.sql` contienen una contraseña de desarrollo local para `'preverix_mcp_ro'@'localhost'`; previo a cualquier entorno productivo o compartido, debe sustituirse por un script parametrizado o creación manual con secreto rotado fuera del control de versiones.

---

## Bloque E. Límites conocidos

El PMV v1.0 no resuelve aún: (1) rastreo web automático programado sobre portales oficiales; (2) verificación criptográfica o biométrica externa de identidad; (3) gestión multi-expediente simultánea ni control de acceso multiusuario por roles; y (4) exposición remota segura del servidor MCP (`mcp/servidor.py`) y del flujo `n8n/flujo_auditoria.json`, los cuales permanecen acotados al entorno local.

---

## Nota de revisión crítica sobre el borrador

Durante la revisión crítica final de esta ficha frente al código real del repositorio (`database/schema.sql`, `database/migration_dia4.sql`, `app/includes/motor_ia.php`, `app/includes/auditor.php` y `app/includes/plan_r01.php`), se corrigieron imprecisiones nominales del borrador inicial: se reemplazaron denominaciones hipotéticas de tabla/estado por los nombres reales implementados (`descarte`, `vigencia pendiente`, `Evidencia parcial`), se verificó la ausencia de citas legales no comprobadas (manteniendo únicamente la referencia conceptual a las Leyes N.° 29733 y N.° 31814 sin numeración inventada de artículos) y se confirmó la coherencia con las 20 pruebas deterministas ejecutadas en PHPUnit (`OK (20 tests, 104 assertions)`), incorporando la regla `VR-9` de bloqueo de PII y la política de rotación de secretos tras el Examen Final `EXF-0036` (2026-12-10).
