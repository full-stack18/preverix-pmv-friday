-- PREVERIX D3 · MySQL/MariaDB compatible con XAMPP
-- Importar una vez en una base vacía llamada preverix_pmv.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS afirmacion;
DROP TABLE IF EXISTS accion;
DROP TABLE IF EXISTS celda_matriz;
DROP TABLE IF EXISTS expediente;
DROP TABLE IF EXISTS vinculo;
DROP TABLE IF EXISTS persona;
DROP TABLE IF EXISTS cargo;
DROP TABLE IF EXISTS fuente;
DROP TABLE IF EXISTS organizacion;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE organizacion (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  razon_social VARCHAR(180) NOT NULL,
  nombre_comercial VARCHAR(180) NOT NULL,
  alias_espanol VARCHAR(180) NOT NULL,
  alias_ingles VARCHAR(180) NOT NULL,
  dominio_oficial VARCHAR(180) NOT NULL,
  pais VARCHAR(80) NOT NULL,
  fuente_identidad_id INT UNSIGNED NOT NULL,
  CONSTRAINT uq_organizacion_dominio UNIQUE (dominio_oficial)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fuente (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  titulo VARCHAR(240) NOT NULL,
  url VARCHAR(1000) NOT NULL,
  tipo ENUM('Oficial institucional','Portal oficial de proveedores','Simulada') NOT NULL,
  fecha_consulta DATE NOT NULL,
  fecha_dato DATE NULL,
  fragmento TEXT NOT NULL,
  es_simulada TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT chk_fuente_codigo_demo CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE organizacion
  ADD CONSTRAINT fk_organizacion_fuente FOREIGN KEY (fuente_identidad_id) REFERENCES fuente(id)
  ON UPDATE RESTRICT ON DELETE RESTRICT;

CREATE TABLE cargo (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  titulo_original VARCHAR(180) NOT NULL,
  idioma_titulo ENUM('es','en') NOT NULL,
  traduccion VARCHAR(180) NULL,
  familia ENUM('Compras de bienes','Procura de proyectos','Contratos') NOT NULL,
  nivel ENUM('Gerencia','Jefatura o Superintendencia','Profesional') NOT NULL,
  es_simulado TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT chk_cargo_codigo_demo CHECK (es_simulado = 0 OR codigo LIKE 'DEMO-%'),
  CONSTRAINT chk_cargo_codigo_oficial CHECK (es_simulado = 1 OR codigo NOT LIKE 'DEMO-%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE persona (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  nombre_completo VARCHAR(180) NOT NULL,
  es_simulada TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT chk_persona_codigo_demo CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%'),
  CONSTRAINT chk_persona_codigo_oficial CHECK (es_simulada = 1 OR codigo NOT LIKE 'DEMO-%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vinculo (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  persona_id INT UNSIGNED NOT NULL,
  cargo_id INT UNSIGNED NULL,
  organizacion_id INT UNSIGNED NOT NULL,
  fuente_id INT UNSIGNED NOT NULL,
  estado ENUM('Activo','Histórico','Pendiente de confirmar') NOT NULL DEFAULT 'Pendiente de confirmar',
  CONSTRAINT chk_vinculo_codigo_demo CHECK (codigo LIKE 'DEMO-%'),
  CONSTRAINT fk_vinculo_persona FOREIGN KEY (persona_id) REFERENCES persona(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_vinculo_cargo FOREIGN KEY (cargo_id) REFERENCES cargo(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_vinculo_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_vinculo_fuente FOREIGN KEY (fuente_id) REFERENCES fuente(id) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expediente (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente VARCHAR(180) NOT NULL,
  pais VARCHAR(80) NOT NULL,
  oferta TEXT NOT NULL,
  objetivo VARCHAR(240) NOT NULL,
  sector VARCHAR(100) NOT NULL,
  relacion_actual VARCHAR(100) NOT NULL,
  areas_interes TEXT NOT NULL,
  ruta ENUM('R00','R01') NOT NULL DEFAULT 'R00',
  estado_avance ENUM('Preparación inicial','Búsqueda activa R00','R00 cumplido','Prospección R01','R01 cumplido') NOT NULL DEFAULT 'Preparación inicial',
  profundidad VARCHAR(80) NOT NULL DEFAULT 'Estándar',
  modo VARCHAR(80) NOT NULL DEFAULT 'Desde cero',
  idiomas_busqueda VARCHAR(80) NOT NULL DEFAULT 'Español e inglés',
  actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE celda_matriz (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT UNSIGNED NOT NULL,
  familia ENUM('Compras de bienes','Procura de proyectos','Contratos') NOT NULL,
  nivel ENUM('Gerencia','Jefatura o Superintendencia','Profesional') NOT NULL,
  aplicabilidad ENUM('Sí','No') NOT NULL DEFAULT 'Sí',
  prioridad ENUM('Alta','Media','Baja') NOT NULL,
  estado ENUM('No iniciada','En progreso','Con evidencia','Bloqueada','No aplicable') NOT NULL DEFAULT 'No iniciada',
  descripcion_hipotesis VARCHAR(240) NOT NULL,
  consulta_es TEXT NULL,
  consulta_en TEXT NULL,
  CONSTRAINT uq_celda_matriz UNIQUE (expediente_id, familia, nivel),
  CONSTRAINT fk_celda_expediente FOREIGN KEY (expediente_id) REFERENCES expediente(id) ON UPDATE RESTRICT ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE accion (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT UNSIGNED NOT NULL,
  hito ENUM('Registro','Categoría','Interlocutor','Presentación','Evaluación','Solicitud de cotización') NOT NULL,
  estado ENUM('pendiente','en curso','completada') NOT NULL DEFAULT 'pendiente',
  descripcion VARCHAR(240) NOT NULL,
  CONSTRAINT fk_accion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente(id) ON UPDATE RESTRICT ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(50) NOT NULL UNIQUE,
  organizacion_id INT UNSIGNED NULL,
  cargo_id INT UNSIGNED NULL,
  persona_id INT UNSIGNED NULL,
  vinculo_id INT UNSIGNED NULL,
  fuente_id INT UNSIGNED NOT NULL,
  atributo VARCHAR(120) NOT NULL,
  valor TEXT NOT NULL,
  fragmento_literal TEXT NOT NULL,
  estado_evidencia ENUM('Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario') NOT NULL,
  estado_vigencia ENUM('vigente con evidencia','vigencia pendiente','histórico') NOT NULL,
  numero_version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  afirmacion_raiz_id INT UNSIGNED NULL,
  afirmacion_anterior_id INT UNSIGNED NULL,
  es_historica TINYINT(1) NOT NULL DEFAULT 0,
  creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_afirmacion_un_sujeto CHECK (
    (organizacion_id IS NOT NULL) + (cargo_id IS NOT NULL) + (persona_id IS NOT NULL) + (vinculo_id IS NOT NULL) = 1
  ),
  CONSTRAINT chk_afirmacion_version CHECK ((numero_version = 1 AND afirmacion_anterior_id IS NULL) OR (numero_version > 1 AND afirmacion_anterior_id IS NOT NULL)),
  CONSTRAINT fk_afirmacion_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_cargo FOREIGN KEY (cargo_id) REFERENCES cargo(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_persona FOREIGN KEY (persona_id) REFERENCES persona(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_vinculo FOREIGN KEY (vinculo_id) REFERENCES vinculo(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_fuente FOREIGN KEY (fuente_id) REFERENCES fuente(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_raiz FOREIGN KEY (afirmacion_raiz_id) REFERENCES afirmacion(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_anterior FOREIGN KEY (afirmacion_anterior_id) REFERENCES afirmacion(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT uq_afirmacion_version_raiz UNIQUE (afirmacion_raiz_id, numero_version),
  INDEX idx_afirmacion_cargo_actual (cargo_id, es_historica),
  INDEX idx_afirmacion_persona_actual (persona_id, es_historica),
  INDEX idx_afirmacion_estado (estado_evidencia, estado_vigencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- En correcciones solo se permite cambiar el indicador histórico. El contenido nunca se sobrescribe.
DELIMITER $$
CREATE TRIGGER trg_afirmacion_no_editar_contenido
BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
  IF NOT (NEW.organizacion_id <=> OLD.organizacion_id)
    OR NOT (NEW.cargo_id <=> OLD.cargo_id)
    OR NOT (NEW.persona_id <=> OLD.persona_id)
    OR NOT (NEW.vinculo_id <=> OLD.vinculo_id)
    OR NOT (NEW.fuente_id <=> OLD.fuente_id)
    OR NOT (NEW.atributo <=> OLD.atributo)
    OR NOT (NEW.valor <=> OLD.valor)
    OR NOT (NEW.fragmento_literal <=> OLD.fragmento_literal)
    OR NOT (NEW.estado_evidencia <=> OLD.estado_evidencia)
    OR (NOT (NEW.estado_vigencia <=> OLD.estado_vigencia)
        AND NOT (OLD.es_historica = 0 AND NEW.es_historica = 1 AND NEW.estado_vigencia = 'histórico'))
    OR NOT (NEW.numero_version <=> OLD.numero_version)
    OR NOT (NEW.afirmacion_raiz_id <=> OLD.afirmacion_raiz_id)
    OR NOT (NEW.afirmacion_anterior_id <=> OLD.afirmacion_anterior_id)
    OR NOT (NEW.creada_en <=> OLD.creada_en)
    OR (NEW.es_historica <> OLD.es_historica
        AND NOT (OLD.es_historica = 0 AND NEW.es_historica = 1 AND NEW.estado_vigencia = 'histórico'))
    OR (OLD.es_historica = 1 AND NEW.es_historica <> OLD.es_historica)
  THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: el contenido de una afirmacion es inmutable; inserte una nueva version.';
  END IF;
END$$

CREATE TRIGGER trg_afirmacion_validar_version
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
  DECLARE v_raiz INT UNSIGNED;
  DECLARE v_version SMALLINT UNSIGNED;
  DECLARE v_historica TINYINT;
  DECLARE v_fuente_simulada TINYINT;
  DECLARE v_org INT UNSIGNED;
  DECLARE v_cargo INT UNSIGNED;
  DECLARE v_persona INT UNSIGNED;
  DECLARE v_vinculo INT UNSIGNED;
  SELECT es_simulada INTO v_fuente_simulada FROM fuente WHERE id = NEW.fuente_id;
  IF (v_fuente_simulada = 1 AND NEW.codigo NOT LIKE 'DEMO-%')
    OR (v_fuente_simulada = 0 AND NEW.codigo LIKE 'DEMO-%') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-8: una afirmacion de fuente simulada debe llevar codigo DEMO-.';
  END IF;
  IF NEW.numero_version = 1 THEN
    IF NEW.afirmacion_anterior_id IS NOT NULL OR NEW.afirmacion_raiz_id IS NOT NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: la primera version no lleva referencia anterior ni raiz.';
    END IF;
  ELSE
    SELECT COALESCE(afirmacion_raiz_id, id), numero_version, es_historica,
           organizacion_id, cargo_id, persona_id, vinculo_id
      INTO v_raiz, v_version, v_historica, v_org, v_cargo, v_persona, v_vinculo
      FROM afirmacion WHERE id = NEW.afirmacion_anterior_id FOR UPDATE;
    IF v_version IS NULL OR v_historica <> 1 OR NEW.numero_version <> v_version + 1
      OR NOT (NEW.afirmacion_raiz_id <=> v_raiz)
      OR NOT (NEW.organizacion_id <=> v_org)
      OR NOT (NEW.cargo_id <=> v_cargo)
      OR NOT (NEW.persona_id <=> v_persona)
      OR NOT (NEW.vinculo_id <=> v_vinculo) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: la nueva version debe seguir a la version historica anterior.';
    END IF;
  END IF;
END$$
DELIMITER ;
