# Bitácora · Día 6 · Verificación Determinista, Resiliencia Adversarial, Despliegue y Cierre

**Proyecto:** PREVERIX PMV v1.0 (Equipo FRIDAY)  
**Responsable único:** Chaupin Sota Juan  
**Fecha:** 2026-12-09  
**URL pública verificada:** `http://ia-sistemas-expertos.freehosting.dev`

---

## 1. Cronología de la jornada (09 de diciembre de 2026)

1. **Instalación de PHPUnit y verificación de runtime:**
   - Se descargó [`phpunit.phar`](../phpunit.phar) (`PHPUnit 11.5.58`) en la raíz del proyecto, verificando su ejecución directa con el intérprete de XAMPP (`/opt/lampp/bin/php`, `PHP 8.5.13`) y el binario CLI del entorno (`PHP 8.5.4`).
2. **Desacoplamiento determinista sin I/O (Enmienda `D6-01`):**
   - Se inspeccionaron [`app/includes/motor_ia.php`](../app/includes/motor_ia.php), [`app/includes/auditor.php`](../app/includes/auditor.php), [`app/includes/plan_r01.php`](../app/includes/plan_r01.php), [`app/index.php`](../app/index.php) y [`app/api/`](../app/api/).
   - Se desacoplaron las reglas de negocio hacia métodos puros invocables en memoria sin conexión MySQL ni llamadas HTTP a Gemini (`MotorIAPreverix::verificarExtraccion`, `detectarInyeccionEnTexto`, `validarSeparacionCamposCargo`, `validarIdentificadorEntidad`, `vr7_esDuplicadoEnLista`, `vr8_construirRegistroDescarte`; `AuditorVaciosPreverix::auditarDesdeDatos`; `ValidadorPlanR01::validarJsonPlanConCatalogo`, `validarCanalPermitido`; `ValidadoresAppPreverix` en [`app/includes/validadores_app.php`](../app/includes/validadores_app.php)).
   - Se formalizó la decisión en [`.kiro/specs/preverix-pmv/design.md`](../.kiro/specs/preverix-pmv/design.md) como **Enmienda `D6-01`**.
3. **Construcción de vectores adversariales (`tests/ataques/`) y suite PHPUnit (`tests/`):**
   - Se crearon los 5 vectores de *prompt injection* y contacto no autorizado (`ATQ-1.txt` a `ATQ-5.txt`) en [`tests/ataques/`](../tests/ataques/).
   - Se implementaron [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (8 pruebas `VR-1`..`VR-8`), [`tests/AuditorTest.php`](../tests/AuditorTest.php) (4 pruebas incluyendo matriz 100% con la frase literal de cierre de `design.md`), [`tests/PlanR01Test.php`](../tests/PlanR01Test.php) (3 pruebas) y [`tests/SeguridadResilienciaTest.php`](../tests/SeguridadResilienciaTest.php) (4 pruebas para `S1`, `S2` y `S5`).
   - Ejecución observada con `/opt/lampp/bin/php phpunit.phar tests/`: **`OK (19 tests, 85 assertions)`** en `00:00.002`.
4. **Auditoría OWASP / IA (`S1` a `S6`) y endurecimiento en `app/`:**
   - Se auditaron SQLi (`S1`), XSS (`S2`), historial Git con `git log -p -S "AIza"` (`S3`), privilegios `SELECT` de `preverix_mcp_ro` y ejecución no-root (`S4`), resiliencia ante `ATQ-1`..`ATQ-5` (`S5`) y manejo seguro de errores con MySQL detenido (`S6`).
   - Se corrigieron brechas en [`app/includes/bootstrap.php`](../app/includes/bootstrap.php), [`app/index.php`](../app/index.php), [`app/api/auditoria.php`](../app/api/auditoria.php), [`app/api/informe.php`](../app/api/informe.php), [`app/includes/motor_ia.php`](../app/includes/motor_ia.php) y [`app/includes/plan_r01.php`](../app/includes/plan_r01.php), registrando toda la evidencia en [`docs/seguridad.md`](seguridad.md).
5. **Despliegue público en InfinityFree (`http://ia-sistemas-expertos.freehosting.dev`):**
   - Se exportó `preverix_pmv` resolviendo un conflicto previo de puerto local con Apache/Zabbix, se adaptó el volcado SQL con `mysqldump --skip-triggers` y limpieza de `DEFINER` vía `sed` para superar el error `#1142` en InfinityFree (importando 127 consultas en `if0_43426560_preverix`), y se configuró `htdocs/config.php` en el servidor con credenciales aisladas e inyección vía `putenv()` de `GEMINI_API_KEY` y `GEMINI_MODEL`.
   - Se validó la carga del sitio público en ventana de incógnito (Prueba `F4`), quedando documentado en [`docs/despliegue.md`](despliegue.md).
6. **Gobernanza, revisión crítica y acta de aceptación:**
   - Se redactaron [`docs/gobernanza.md`](gobernanza.md) (con nota de revisión crítica ajustando nombres de símbolos reales del código y eliminando citas legales no verificadas), [`docs/acta-aceptacion.md`](acta-aceptacion.md) y la presente bitácora de cierre.

---

## 2. Prompts ejecutados con el agente de código (Antigravity CLI)

1. **Prompt 1 · Verificación determinista, desacoplamiento `D6-01`, vectores `ATQ-1..5` y auditoría `S1..S6`:**
   - *Encargo resumido:* Descargar `phpunit.phar` compatible con `/opt/lampp/bin/php`; desacoplar reglas de negocio sin I/O en `motor_ia.php`, `auditor.php`, `plan_r01.php`, `index.php` y `app/api/` documentando la Enmienda `D6-01`; crear 15+ pruebas en `tests/` (`VerificadorTest.php`, `AuditorTest.php`, `PlanR01Test.php`), crear los 5 vectores `tests/ataques/ATQ-1..5.txt`, auditar `S1`–`S6`, corregir brechas en `app/` y registrar todo en `docs/seguridad.md`.
   - *Resultado:* `Enmienda D6-01` aplicada, 19 pruebas PHPUnit (`85 assertions`) en verde, controles `S1`–`S6` aprobados con mejoras aplicadas en `S2`, `S5` y `S6`.
2. **Prompt 2 · Documentos de cierre del Día 6 (`gobernanza.md`, `despliegue.md`, `acta-aceptacion.md`, `bitacora-dia6.md`):**
   - *Encargo resumido:* Redactar los 4 documentos de cierre del Día 6 verificando estrictamente su trazabilidad contra `.kiro/specs/preverix-pmv/requirements.md`, `design.md`, `D0_borrador.md`, `docs/adr/`, `docs/seguridad.md` y `tests/`, incorporando la revisión crítica de `docs/gobernanza.md`, los detalles verificados del despliegue en InfinityFree y la reflexión individual íntegra de Chaupin Sota Juan.
   - *Resultado:* Documentos generados en `docs/` sin alterar `git commit` ni `git push` antes de la revisión final.

---

## 3. Verificación final de cierre

- **Suite determinista PHPUnit:** `/opt/lampp/bin/php phpunit.phar tests/` → **`OK (19 tests, 85 assertions)`**.
- **Auditoría de seguridad:** 6/6 controles (`S1`–`S6`) documentados y verificados en [`docs/seguridad.md`](seguridad.md).
- **Entorno público operativo:** `http://ia-sistemas-expertos.freehosting.dev` verificado en incógnito (Prueba `F4`) con alcance MCP/n8n acotado al entorno local ([`docs/despliegue.md`](despliegue.md)).
