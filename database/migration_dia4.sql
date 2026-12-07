-- PREVERIX D4 · Migración sobre preverix_pmv (MySQL/MariaDB compatible con XAMPP)
SET NAMES utf8mb4;
USE preverix_pmv;

-- 1. Ampliar ENUM tipo en fuente (conservando valores del Día 3) y ajustar chk_fuente_codigo_demo
ALTER TABLE fuente
  DROP CONSTRAINT chk_fuente_codigo_demo;

ALTER TABLE fuente
  MODIFY COLUMN tipo ENUM(
    'Oficial institucional',
    'Portal oficial de proveedores',
    'Oficial del cliente',
    'Declaración del profesional',
    'Tercero',
    'Simulada'
  ) NOT NULL;

ALTER TABLE fuente
  ADD CONSTRAINT chk_fuente_codigo_demo CHECK (
    (tipo = 'Simulada' AND es_simulada = 1 AND codigo LIKE 'DEMO-%')
    OR (tipo <> 'Simulada' AND (es_simulada = 0 OR codigo LIKE 'DEMO-%'))
  );

-- 2. Tabla descarte para auditar propuestas rechazadas o descartadas del extractor IA
CREATE TABLE IF NOT EXISTS descarte (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fuente_id INT UNSIGNED NOT NULL,
  regla_codigo VARCHAR(10) NOT NULL,
  motivo VARCHAR(255) NOT NULL,
  sujeto_tipo VARCHAR(50) NULL,
  sujeto VARCHAR(180) NULL,
  atributo VARCHAR(120) NULL,
  valor TEXT NULL,
  fragmento_literal TEXT NULL,
  payload_json TEXT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_descarte_fuente FOREIGN KEY (fuente_id) REFERENCES fuente(id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  INDEX idx_descarte_fuente (fuente_id),
  INDEX idx_descarte_regla (regla_codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Usuario de solo lectura para servidor MCP Python
CREATE USER IF NOT EXISTS 'preverix_mcp_ro'@'localhost' IDENTIFIED BY 'PreverixMcp2026!';
GRANT SELECT ON preverix_pmv.* TO 'preverix_mcp_ro'@'localhost';
FLUSH PRIVILEGES;
