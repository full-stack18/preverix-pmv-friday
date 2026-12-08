-- PREVERIX D5 · Migración sobre preverix_pmv (MySQL/MariaDB compatible con XAMPP)
-- Idempotente: no modifica ni destruye tablas del Día 3 ni del Día 4.
SET NAMES utf8mb4;
USE preverix_pmv;

-- 1. Tabla informe_auditoria para persistir ejecuciones del Auditor de Vacíos (n8n / web)
CREATE TABLE IF NOT EXISTS informe_auditoria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha_ejecucion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_vacios INT NOT NULL,
  resumen VARCHAR(1000) NOT NULL,
  detalle_json JSON NOT NULL,
  origen VARCHAR(50) NOT NULL DEFAULT 'n8n',
  INDEX idx_informe_auditoria_fecha (fecha_ejecucion),
  INDEX idx_informe_auditoria_origen (origen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla accion_r01 para persistir pasos validados del Plan Estratégico R01
CREATE TABLE IF NOT EXISTS accion_r01 (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  paso INT NOT NULL,
  hito VARCHAR(80) NOT NULL,
  accion TEXT NOT NULL,
  cargo_o_canal VARCHAR(200) NOT NULL,
  pertinencia ENUM('alta','media','baja') NOT NULL,
  confianza VARCHAR(80) NOT NULL,
  afirmaciones_citadas JSON NOT NULL,
  es_verificacion TINYINT(1) NOT NULL DEFAULT 0,
  simulado TINYINT(1) NOT NULL DEFAULT 0,
  estado ENUM('pendiente','en_curso','completada') NOT NULL DEFAULT 'pendiente',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_accion_r01_expediente_paso (expediente_id, paso),
  INDEX idx_accion_r01_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Privilegios de solo lectura sobre las tablas del Día 5 para el servidor MCP Python
CREATE USER IF NOT EXISTS 'preverix_mcp_ro'@'localhost' IDENTIFIED BY 'PreverixMcp2026!';
GRANT SELECT ON preverix_pmv.informe_auditoria TO 'preverix_mcp_ro'@'localhost';
GRANT SELECT ON preverix_pmv.accion_r01 TO 'preverix_mcp_ro'@'localhost';
FLUSH PRIVILEGES;
