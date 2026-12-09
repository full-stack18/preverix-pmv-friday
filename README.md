# PREVERIX PMV v1.0 · Equipo FRIDAY

**Integrante y responsable total:** Chaupin Sota Juan  
**Versión:** PMV v1.0 (cierre Días 3–6)  
**Entorno público verificado:** `http://ia-sistemas-expertos.freehosting.dev`

PREVERIX es un sistema experto orientado a organizar evidencia pública trazable para preparar la prospección B2B del caso académico **Minera Las Bambas** con una oferta **FRP/PRFV**. El PMV combina una aplicación PHP sin frameworks sobre MySQL/MariaDB, un extractor asistido por IA con verificador determinista (`VR-1`..`VR-8`), un auditor de vacíos `3 × 3`, un servidor MCP de solo lectura para el Agente Estratega R01, orquestación en n8n y una suite de pruebas deterministas con PHPUnit.

Los cargos, personas y fuentes con prefijo `DEMO-` son datos ficticios claramente marcados para demostración y no representan trabajadores ni la estructura real de Minera Las Bambas.

---

## Arquitectura y capacidades del PMV

### Aplicación web (`app/index.php`)
- **P1 · Ficha de expediente (`expediente`):** define cliente, país, oferta, objetivo comercial y estado de avance (`R00 → R01`).
- **P2 · Directorio (`directorio`):** filtra cargos y personas por familia, nivel, estado de evidencia y vigencia; distingue registros reales/sugeridos de simulados (`DEMO-`), cargos sin titular y personas sin cargo.
- **P3 · Detalle y evidencia (`detalle`):** separa título original (`titulo_original`), idioma y traducción; enlaza fuentes con `fecha_dato` / `fecha_consulta` y conserva versiones históricas (`INV-6`).
- **P4 · Registrar / corregir (`afirmacion`):** exige fuente, atributo, valor y fragmento literal; toda corrección crea una nueva versión sin sobrescribir la anterior.
- **P5 · Extraer afirmaciones (`extraer`):** envía texto de una fuente al extractor IA (`prompts/extractor_v1.md` + Gemini) y aplica el verificador determinista `VR-1`..`VR-8` (`app/includes/motor_ia.php`), registrando rechazos en `descarte`.
- **P6 · Mapa y auditoría (`mapa`):** ejecuta la matriz determinista `3 × 3` (3 familias × 3 niveles) mediante `AuditorVaciosPreverix` (`app/includes/auditor.php`) y declara vacíos con cierre explícito de no exhaustividad.
- **P7 · Plan R01 (`plan_r01`):** valida JSON generado por el Agente Estratega (`ValidadorPlanR01` en `app/includes/plan_r01.php`) antes de persistir pasos en `accion_r01`, y muestra el historial de `informe_auditoria`.
- **P8 · Reporte R01 (`reporte_r01`):** vista imprimible del expediente, matriz `3 × 3` y Plan R01 (exportada en `docs/reporte-r01.pdf`).

### APIs, MCP y orquestación
- **`app/api/auditoria.php` (`GET`):** expone la auditoría `3 × 3` en JSON (`total_vacios`, `conteo_por_estado`, `vacios`, `celdas`, `mensaje_cierre`).
- **`app/api/informe.php` (`POST`):** valida, sanitiza y persiste informes de ejecución en `informe_auditoria`.
- **Servidor MCP de solo lectura (`mcp/servidor.py`):** implementa las herramientas `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente` usando el rol MySQL `'preverix_mcp_ro'@'localhost'` (`GRANT SELECT`) y el prompt `prompts/estratega_v1.md`.
- **Flujo n8n (`n8n/flujo_auditoria.json`):** consulta `GET /api/auditoria.php` y registra el resultado vía `POST /api/informe.php`.

---

## Instalación local (XAMPP / PHP + MySQL)

1. Copia o clona el repositorio dentro de `htdocs` de tu instalación de XAMPP (por ejemplo `C:\xampp\htdocs\preverix-pmv-friday` en Windows o `/opt/lampp/htdocs/preverix-pmv-friday` en Linux), o sírvelo directamente con PHP CLI para pruebas locales.
2. Inicia **Apache** y **MySQL/MariaDB** en XAMPP.
3. En phpMyAdmin (o cliente `mysql`), crea una base vacía llamada `preverix_pmv` con cotejamiento `utf8mb4_unicode_ci`.
4. Importa los scripts SQL en orden estricto:
   1. `database/schema.sql` — 9 tablas núcleo, restricciones `CHECK` (`INV-8`) y triggers de historial inmutable (`INV-6`).
   2. `database/seed.sql` — datos iniciales (importar únicamente sobre la base vacía).
   3. `database/migration_dia4.sql` — ampliación de `fuente.tipo`, tabla `descarte` y usuario MCP `'preverix_mcp_ro'@'localhost'`.
   4. `database/migration_dia5.sql` — tablas `informe_auditoria`, `accion_r01` y permisos `SELECT` adicionales para MCP.
5. Crea `app/config.php` (excluido de Git) retornando el arreglo de conexión que espera `app/includes/bootstrap.php`:
   ```php
   <?php
   return [
       'host' => '127.0.0.1',
       'database' => 'preverix_pmv',
       'charset' => 'utf8mb4',
       'username' => 'root',
       'password' => '',
   ];
   ```
6. Para usar el extractor IA (`P5`) o el servidor MCP local, crea `.env` en la raíz del proyecto (excluido de Git):
   ```dotenv
   GEMINI_API_KEY=tu_clave_aqui
   GEMINI_MODEL=gemini-2.5-flash
   DB_HOST=127.0.0.1
   DB_NAME=preverix_pmv
   MCP_DB_USER=preverix_mcp_ro
   MCP_DB_PASS=PreverixMcp2026!
   ```
7. Abre la aplicación en `http://localhost/preverix-pmv-friday/app/` (o ejecuta `php -S 127.0.0.1:8000 -t app` y entra a `http://127.0.0.1:8000/index.php`).

La aplicación usa PDO con consultas preparadas (`ATTR_EMULATE_PREPARES => false`), `utf8mb4`, tokens CSRF en formularios POST y escape contextual (`e()`, `safe_url()`). No requiere Composer, npm ni frameworks PHP.

---

## Servidor MCP local y flujo n8n

Tanto el servidor MCP como el flujo n8n operan únicamente en el entorno local (ver alcance en `docs/despliegue.md`):

- **Servidor MCP (`mcp/README.md`):**
  ```bash
  python3 -m venv .venv
  .venv/bin/pip install -r mcp/requirements.txt
  ```
- **Flujo n8n:** importa `n8n/flujo_auditoria.json` en n8n apuntando al servidor local (`http://127.0.0.1:8000/api/auditoria.php` e `informe.php`).

---

## Pruebas automatizadas y verificación

### Suite PHPUnit (sin conexión a BD ni llamadas externas)
Los validadores desacoplados (`Enmienda D6-01`) y la resistencia a los 5 vectores de ataque (`tests/ataques/ATQ-1.txt` a `ATQ-5.txt`) se ejecutan con:

```bash
php phpunit.phar tests/
```

Resultado verificado en cierre (`v1.0`): **`OK (19 tests, 85 assertions)`** entre:
- `tests/VerificadorTest.php` (`VR-1`..`VR-8`)
- `tests/AuditorTest.php` (matriz `3 × 3` y frase literal de no exhaustividad)
- `tests/PlanR01Test.php` (citas, ortogonalidad pertinencia/confianza y validación estructural)
- `tests/SeguridadResilienciaTest.php` (`S1`, `S2`, `S5` y bloqueo de canales prohibidos)

### Verificación SQL de la semilla base
Tras importar `database/schema.sql` y `database/seed.sql`, estas consultas permiten comprobar los mínimos iniciales:

```sql
SELECT COUNT(*) AS fuentes FROM fuente;
SELECT COUNT(*) AS fuentes_oficiales FROM fuente WHERE es_simulada = 0;
SELECT COUNT(*) AS fuentes_demo FROM fuente WHERE es_simulada = 1;
SELECT COUNT(*) AS cargos FROM cargo;
SELECT COUNT(*) AS personas_demo FROM persona WHERE es_simulada = 1;
SELECT COUNT(*) AS vinculos FROM vinculo;
SELECT COUNT(*) AS vinculos_sin_cargo FROM vinculo WHERE cargo_id IS NULL;
SELECT COUNT(*) AS afirmaciones FROM afirmacion;
SELECT estado_evidencia, COUNT(*) FROM afirmacion GROUP BY estado_evidencia;
SELECT estado_vigencia, COUNT(*) FROM afirmacion GROUP BY estado_vigencia;
SELECT COUNT(*) AS celdas_matriz FROM celda_matriz;
SELECT hito, estado FROM accion ORDER BY id;
```

---

## Estructura del repositorio

- `app/` — aplicación web (`index.php`), endpoints (`api/`), estilos (`assets/`) y lógica determinista (`includes/`).
- `database/` — `schema.sql`, `seed.sql`, `migration_dia4.sql` y `migration_dia5.sql`.
- `prompts/` — contratos de prompts `extractor_v1.md` y `estratega_v1.md`.
- `mcp/` — servidor MCP de solo lectura (`servidor.py`, `requirements.txt`, `README.md`).
- `n8n/` — definición del flujo `flujo_auditoria.json`.
- `tests/` — suite PHPUnit (`*Test.php`) y vectores adversariales (`tests/ataques/ATQ-1.txt`..`ATQ-5.txt`).
- `docs/` — bitácoras (`bitacora-dia3.md`..`bitacora-dia6.md`), ADRs (`docs/adr/`), pruebas (`pruebas-dia4.md`, `pruebas-dia5.md`), auditoría OWASP/IA (`seguridad.md`), gobernanza (`gobernanza.md`), despliegue (`despliegue.md`), `reporte-r01.pdf` y `acta-aceptacion.md`.
- `.kiro/specs/preverix-pmv/` — especificación de requisitos (`requirements.md`) y diseño con enmiendas (`design.md`).

---

## Límites de la demostración

- La base no afirma que los cargos o las personas `DEMO-` existan en Minera Las Bambas; no almacena correos ni teléfonos personales ni registra contacto real con la empresa.
- El sistema prohíbe canales personales o redes sociales en el Plan R01 y declara explícitamente la no exhaustividad de la búsqueda pública.
- En el entorno público (`http://ia-sistemas-expertos.freehosting.dev`), solo se despliega `app/` junto con la base `if0_43426560_preverix` (sin triggers por restricciones del plan gratuito, manteniendo las validaciones en la capa PHP); MCP y n8n permanecen en local.
