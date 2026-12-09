# Documento de Despliegue Público · PREVERIX PMV v1.0

**Proyecto:** PREVERIX PMV v1.0 (Equipo FRIDAY · Chaupin Sota Juan)  
**Fecha:** 2026-12-09  
**URL pública verificada:** `http://ia-sistemas-expertos.freehosting.dev`

---

## 1. Opción de despliegue seleccionada

- **Opción elegida:** **Opción 1 — Hosting web gratuito con PHP y MySQL (InfinityFree)**.
- **Datos del entorno remoto:**
  - **Cuenta de hosting:** `if0_43426560`
  - **Servidor MySQL remoto:** `sql109.infinityfree.com`
  - **Base de datos:** `if0_43426560_preverix`
  - **Raíz web publicada:** carpeta `htdocs/` conteniendo exclusivamente el código de [`app/`](../app/) (`index.php`, `includes/`, `api/`, `assets/` y `config.php` local del servidor).
- **Verificación en navegador (Prueba F4):** Se accedió en ventana de incógnito a `http://ia-sistemas-expertos.freehosting.dev`, confirmando la carga íntegra del expediente DEMO de Minera Las Bambas, directorio de entidades (`P2`), detalle e historial (`P3`), auditoría `3 × 3` (`P6`), Plan R01 (`P7`) y reporte imprimible (`P8`).

---

## 2. Seguridad de configuración, secretos y alcance del entorno local

1. **Aislamiento de credenciales y secretos:**
   - Las credenciales de conexión MySQL (`sql109.infinityfree.com`, base `if0_43426560_preverix`, usuario `if0_43426560`) y la clave `GEMINI_API_KEY` residen únicamente en el archivo `htdocs/config.php` directamente en el servidor remoto.
   - El archivo local `app/config.php` está excluido del control de versiones mediante [`app/.gitignore`](../app/.gitignore) y `.env` mediante [`.gitignore`](../.gitignore); el historial Git no contiene claves `AIza...` (verificado en [`docs/seguridad.md`](seguridad.md)).
2. **Usuario dedicado no-root:**
   - La aplicación web en InfinityFree se conecta a MySQL con el usuario dedicado de cuenta `if0_43426560` (sin privilegios de `root` ni de administración global del servidor).
3. **Declaración explícita de alcance (Sección 7 del Documento 6):**
   - El servidor MCP de solo lectura ([`mcp/servidor.py`](../mcp/servidor.py) con usuario `'preverix_mcp_ro'@'localhost'`) y el flujo de orquestación n8n ([`n8n/flujo_auditoria.json`](../n8n/flujo_auditoria.json)) **permanecen desplegados exclusivamente en el entorno local**, conforme al alcance permitido por la Sección 7 del Documento 6, manteniendo separada la interfaz web pública de las herramientas de escritorio/orquestación.

---

## 3. Procedimiento seguido y resolución de incidencias

### Paso 1 · Exportación de la base `preverix_pmv` desde XAMPP local
- **Incidencia 1 (conflicto de puerto local con Apache/Zabbix):** Al iniciar XAMPP para exportar la base local, el puerto web/servicio se encontraba ocupado por un demonio local previo (Zabbix/Apache del sistema).
- **Solución:** Se detuvo temporalmente el servicio local en conflicto, se inició XAMPP y se verificó la disponibilidad de `preverix_pmv` antes de ejecutar `mysqldump`.

### Paso 2 · Adaptación del volcado SQL para phpMyAdmin en InfinityFree
- **Incidencia 2 (error `#1142 - TRIGGER comando denegado` y cláusulas `DEFINER`):** El plan gratuito de InfinityFree no concede privilegios `TRIGGER` ni `SUPER`/`SET_USER_ID` para cláusulas `DEFINER` en vistas o rutinas.
- **Solución:** Se exportó el esquema y datos con `mysqldump --skip-triggers`, se depuraron las cláusulas `DEFINER` mediante `sed` y se importó el archivo resultante en phpMyAdmin sobre `if0_43426560_preverix`, completando limpiamente **127 consultas**. La inmutabilidad de versiones (`INV-6`) y demás invariantes siguen aplicándose de forma estricta en la capa PHP ([`app/index.php`](../app/index.php), [`app/includes/motor_ia.php`](../app/includes/motor_ia.php) y [`app/includes/plan_r01.php`](../app/includes/plan_r01.php)).

### Paso 3 · Publicación de `app/` e inyección de variables para Gemini
- **Incidencia 3 (carga de variables sin `.env` en la raíz pública `htdocs/`):** Como el despliegue público expone únicamente el contenido de `app/` dentro de `htdocs/` y [`app/includes/motor_ia.php`](../app/includes/motor_ia.php) lee `GEMINI_API_KEY` y `GEMINI_MODEL` desde `.env` o `getenv()`, el entorno remoto requería disponer de esas variables sin subir un `.env` al directorio público web.
- **Solución:** Se inyectaron `GEMINI_API_KEY` y `GEMINI_MODEL` mediante `putenv()` dentro de `htdocs/config.php` directamente en el servidor InfinityFree (fuera del repositorio Git), permitiendo que `MotorIAPreverix::cargarEnv()` resuelva la configuración vía `getenv()` sin exponer secretos en código fuente rastreado.
