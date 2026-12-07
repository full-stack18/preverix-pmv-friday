# Servidor MCP de Solo Lectura — PREVERIX

Este módulo implementa el servidor **Model Context Protocol (MCP)** en Python usando `FastMCP` para consultar la base de evidencias `preverix_pmv` (MySQL/MariaDB) con privilegios estrictamente de solo lectura.

## Arquitectura de solo lectura

- **Aislamiento de credenciales:** el servidor se conecta mediante el usuario dedicado `'preverix_mcp_ro'@'localhost'`, creado en [`database/migration_dia4.sql`](../database/migration_dia4.sql) únicamente con `GRANT SELECT ON preverix_pmv.*`.
- **Sin herramientas de escritura:** `mcp/servidor.py` no expone operaciones `INSERT`, `UPDATE`, `DELETE` ni `DDL`; todas las consultas se limitan a lecturas parametrizadas sobre el estado vigente (`es_historica = 0`).
- **Configuración externa:** las credenciales se cargan desde el archivo `.env` en la raíz del proyecto (excluido del repositorio por `.gitignore`).

## Variables de entorno requeridas (`.env`)

```dotenv
DB_HOST=127.0.0.1
DB_NAME=preverix_pmv
MCP_DB_USER=preverix_mcp_ro
MCP_DB_PASS=PreverixMcp2026!
```

## Instalación local

```bash
python3 -m venv .venv
.venv/bin/pip install -r mcp/requirements.txt
```

## Herramientas expuestas

### 1. `buscar_cargos(familia: str = "", nivel: str = "", solo_sin_titular: bool = False) -> list[dict]`
Consulta la tabla `cargo` permitiendo filtrar opcionalmente por:
- `familia`: `'Compras de bienes'`, `'Procura de proyectos'` o `'Contratos'`.
- `nivel`: `'Gerencia'`, `'Jefatura o Superintendencia'` o `'Profesional'`.
- `solo_sin_titular`: cuando es `True`, excluye cargos que tengan un vínculo activo o pendiente en `vinculo` (`estado <> 'Histórico'`).

Devuelve `codigo`, `titulo_original`, `idioma_titulo`, `traduccion`, `familia`, `nivel` y el `estado_evidencia` de su afirmación de título actual (`es_historica = 0`).

### 2. `ver_afirmaciones(codigo: str) -> list[dict]`
Recibe el código (por ejemplo `DEMO-CAR-001` o `DEMO-PER-001`) o el nombre de un cargo o persona y consulta `afirmacion` (`es_historica = 0`) unida con `fuente`, `cargo` y `persona`.

Devuelve `afirmacion_codigo`, `entidad_codigo`, `entidad_nombre`, `atributo`, `valor`, `estado_evidencia`, `estado_vigencia`, `fuente_codigo`, `fuente_tipo`, `fecha_dato` y `fecha_consulta` (fechas convertidas a `str`).

## Cómo probar la restricción `SELECT` frente a un `INSERT`

Para verificar en MariaDB/MySQL que el usuario `preverix_mcp_ro` no puede modificar ni insertar datos:

```bash
mysql -h 127.0.0.1 -u preverix_mcp_ro -pPreverixMcp2026! preverix_pmv -e "SELECT COUNT(*) FROM cargo;"
```

La consulta `SELECT` debe ejecutarse con éxito. Luego intenta un `INSERT`:

```bash
mysql -h 127.0.0.1 -u preverix_mcp_ro -pPreverixMcp2026! preverix_pmv -e "INSERT INTO persona (codigo, nombre_completo, es_simulada) VALUES ('DEMO-PER-999', 'Prueba bloqueo', 1);"
```

El motor debe rechazar la sentencia con **ERROR 1142 (42000): INSERT command denied to user 'preverix_mcp_ro'@'localhost' for table 'persona'**, demostrando que el acceso de solo lectura se cumple a nivel de base de datos.
