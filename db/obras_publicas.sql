-- SIGOP | Esquema completo + datos iniciales. SOLO DESARROLLO. MySQL 8.0.16+ / 8.4
-- ¡ATENCIÓN! Borra y recrea la base sigop_arequipa cada vez que se ejecuta.
-- Importes en PEN. Fechas y horas de auditoría en UTC: la aplicación también debe
-- ejecutar SET time_zone = '+00:00' al conectarse.
SET NAMES utf8mb4;
SET time_zone = '+00:00';
DROP DATABASE IF EXISTS sigop_arequipa;
CREATE DATABASE sigop_arequipa CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE sigop_arequipa;

-- ============ 1. ORGANIZACIÓN ============
CREATE TABLE entidades (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ruc CHAR(11) NOT NULL,
  nombre VARCHAR(250) NOT NULL,
  tipo ENUM('GOBIERNO_REGIONAL','MUNICIPALIDAD_PROVINCIAL','MUNICIPALIDAD_DISTRITAL','OTRA') NOT NULL,
  codigo_pliego VARCHAR(12),
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT uq_entidades_ruc UNIQUE (ruc),
  CONSTRAINT ck_entidades_ruc CHECK (ruc REGEXP '^20[0-9]{9}$')
) ENGINE=InnoDB;

CREATE TABLE unidades_ejecutoras (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entidad_id BIGINT UNSIGNED NOT NULL,
  codigo VARCHAR(20) NOT NULL,
  nombre VARCHAR(250) NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT uq_ue_codigo UNIQUE (entidad_id, codigo),
  CONSTRAINT uq_ue_entidad UNIQUE (entidad_id, id),
  CONSTRAINT fk_ue_entidad FOREIGN KEY (entidad_id) REFERENCES entidades (id)
) ENGINE=InnoDB;

CREATE TABLE areas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entidad_id BIGINT UNSIGNED NOT NULL,
  area_padre_id BIGINT UNSIGNED NULL,
  codigo VARCHAR(30) NOT NULL,
  nombre VARCHAR(150) NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT uq_areas_codigo UNIQUE (entidad_id, codigo),
  CONSTRAINT uq_areas_entidad UNIQUE (entidad_id, id),
  CONSTRAINT fk_areas_entidad FOREIGN KEY (entidad_id) REFERENCES entidades (id),
  CONSTRAINT fk_areas_padre FOREIGN KEY (entidad_id, area_padre_id) REFERENCES areas (entidad_id, id)
) ENGINE=InnoDB;

-- ============ 2. USUARIOS Y PERMISOS ============
CREATE TABLE usuarios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  documento VARCHAR(20) NULL,
  nombres VARCHAR(120) NOT NULL,
  apellidos VARCHAR(120) NOT NULL,
  correo VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL COMMENT 'Hash Argon2id o bcrypt, nunca texto plano',
  debe_cambiar_password BOOLEAN NOT NULL DEFAULT TRUE,
  intentos_fallidos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta DATETIME NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  ultimo_acceso DATETIME NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_usuarios_correo UNIQUE (correo),
  CONSTRAINT uq_usuarios_documento UNIQUE (documento)
) ENGINE=InnoDB;

CREATE TABLE usuarios_entidad (
  entidad_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (entidad_id, usuario_id),
  CONSTRAINT fk_usuent_entidad FOREIGN KEY (entidad_id) REFERENCES entidades (id),
  CONSTRAINT fk_usuent_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;

-- Historial de áreas y cargos. La aplicación debe evitar periodos solapados.
CREATE TABLE asignaciones_area (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entidad_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  area_id BIGINT UNSIGNED NOT NULL,
  cargo VARCHAR(150) NOT NULL,
  documento_designacion VARCHAR(100),
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NULL,
  CONSTRAINT ck_asig_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
  CONSTRAINT fk_asig_usuario FOREIGN KEY (entidad_id, usuario_id) REFERENCES usuarios_entidad (entidad_id, usuario_id),
  CONSTRAINT fk_asig_area FOREIGN KEY (entidad_id, area_id) REFERENCES areas (entidad_id, id)
) ENGINE=InnoDB;

CREATE TABLE roles (
  codigo VARCHAR(40) PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

-- Cada operación del módulo es un atributo (columna) y coincide con la acción de sus permisos
CREATE TABLE modulos (
  codigo VARCHAR(40) PRIMARY KEY COMMENT 'Prefijo de sus permisos: modulo.accion',
  nombre VARCHAR(100) NOT NULL,
  ver BOOLEAN NOT NULL DEFAULT FALSE,
  registrar BOOLEAN NOT NULL DEFAULT FALSE,
  editar BOOLEAN NOT NULL DEFAULT FALSE,
  aprobar BOOLEAN NOT NULL DEFAULT FALSE,
  gestionar BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;

CREATE TABLE permisos (
  codigo VARCHAR(60) PRIMARY KEY,
  descripcion VARCHAR(200) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE roles_permisos (
  rol_codigo VARCHAR(40) NOT NULL,
  permiso_codigo VARCHAR(60) NOT NULL,
  PRIMARY KEY (rol_codigo, permiso_codigo),
  CONSTRAINT fk_rolper_rol FOREIGN KEY (rol_codigo) REFERENCES roles (codigo),
  CONSTRAINT fk_rolper_permiso FOREIGN KEY (permiso_codigo) REFERENCES permisos (codigo)
) ENGINE=InnoDB;

-- El rol se otorga por entidad
CREATE TABLE usuarios_roles (
  entidad_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  rol_codigo VARCHAR(40) NOT NULL,
  PRIMARY KEY (entidad_id, usuario_id, rol_codigo),
  CONSTRAINT fk_usurol_usuario FOREIGN KEY (entidad_id, usuario_id) REFERENCES usuarios_entidad (entidad_id, usuario_id),
  CONSTRAINT fk_usurol_rol FOREIGN KEY (rol_codigo) REFERENCES roles (codigo)
) ENGINE=InnoDB;

-- ============ 3. PROYECTOS Y OBRAS ============
CREATE TABLE proyectos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entidad_id BIGINT UNSIGNED NOT NULL,
  unidad_ejecutora_id BIGINT UNSIGNED NULL,
  cui CHAR(7) NOT NULL COMMENT 'Código Único de Inversiones',
  nombre VARCHAR(500) NOT NULL,
  monto_inversion DECIMAL(18,2) NOT NULL DEFAULT 0,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT uq_proyectos_cui UNIQUE (entidad_id, cui),
  CONSTRAINT uq_proyectos_entidad UNIQUE (entidad_id, id),
  CONSTRAINT ck_proyectos_cui CHECK (cui REGEXP '^[0-9]{7}$'),
  CONSTRAINT ck_proyectos_monto CHECK (monto_inversion >= 0),
  CONSTRAINT fk_proyectos_entidad FOREIGN KEY (entidad_id) REFERENCES entidades (id),
  CONSTRAINT fk_proyectos_ue FOREIGN KEY (entidad_id, unidad_ejecutora_id) REFERENCES unidades_ejecutoras (entidad_id, id)
) ENGINE=InnoDB;

CREATE TABLE obras (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entidad_id BIGINT UNSIGNED NOT NULL,
  proyecto_id BIGINT UNSIGNED NOT NULL,
  area_id BIGINT UNSIGNED NULL COMMENT 'Área usuaria o responsable',
  codigo VARCHAR(30) NOT NULL,
  nombre VARCHAR(500) NOT NULL,
  modalidad ENUM('CONTRATA','ADMINISTRACION_DIRECTA') NOT NULL,
  estado ENUM('PLANIFICADA','EN_EJECUCION','SUSPENDIDA','PARALIZADA','CULMINADA','RECIBIDA','LIQUIDADA','CANCELADA') NOT NULL DEFAULT 'PLANIFICADA',
  ubigeo CHAR(6) NULL,
  direccion VARCHAR(250),
  presupuesto_expediente DECIMAL(18,2) NOT NULL,
  plazo_dias INT UNSIGNED NOT NULL,
  fecha_inicio DATE NULL,
  fecha_fin_real DATE NULL,
  creado_por BIGINT UNSIGNED NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_obras_codigo UNIQUE (entidad_id, codigo),
  CONSTRAINT uq_obras_entidad UNIQUE (entidad_id, id),
  CONSTRAINT ck_obras_ubigeo CHECK (ubigeo IS NULL OR ubigeo REGEXP '^[0-9]{6}$'),
  CONSTRAINT ck_obras_presupuesto CHECK (presupuesto_expediente >= 0),
  CONSTRAINT ck_obras_plazo CHECK (plazo_dias > 0),
  CONSTRAINT ck_obras_fechas CHECK (fecha_fin_real IS NULL OR (fecha_inicio IS NOT NULL AND fecha_fin_real >= fecha_inicio)),
  INDEX ix_obras_estado (entidad_id, estado),
  CONSTRAINT fk_obras_proyecto FOREIGN KEY (entidad_id, proyecto_id) REFERENCES proyectos (entidad_id, id),
  CONSTRAINT fk_obras_area FOREIGN KEY (entidad_id, area_id) REFERENCES areas (entidad_id, id),
  CONSTRAINT fk_obras_creador FOREIGN KEY (creado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB;

-- El responsable puede ser externo y no tener cuenta en el sistema
CREATE TABLE obra_responsables (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  obra_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NULL,
  funcion ENUM('RESIDENTE','INSPECTOR','SUPERVISOR','COORDINADOR') NOT NULL,
  nombre_completo VARCHAR(240) NOT NULL,
  colegiatura VARCHAR(20),
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NULL,
  CONSTRAINT ck_obraresp_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
  CONSTRAINT fk_obraresp_obra FOREIGN KEY (obra_id) REFERENCES obras (id),
  CONSTRAINT fk_obraresp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;

-- Sirve para ambas modalidades. Porcentajes acumulados a la fecha del periodo.
CREATE TABLE avances_obra (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  obra_id BIGINT UNSIGNED NOT NULL,
  periodo DATE NOT NULL COMMENT 'Primer día del mes',
  fisico_programado DECIMAL(5,2) NOT NULL,
  fisico_ejecutado DECIMAL(5,2) NOT NULL,
  gasto_acumulado DECIMAL(18,2) NOT NULL DEFAULT 0,
  observaciones TEXT,
  registrado_por BIGINT UNSIGNED NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_avances_periodo UNIQUE (obra_id, periodo),
  CONSTRAINT ck_avances_periodo CHECK (DAYOFMONTH(periodo) = 1),
  CONSTRAINT ck_avances_valores CHECK (fisico_programado BETWEEN 0 AND 100 AND fisico_ejecutado BETWEEN 0 AND 100 AND gasto_acumulado >= 0),
  CONSTRAINT fk_avances_obra FOREIGN KEY (obra_id) REFERENCES obras (id),
  CONSTRAINT fk_avances_usuario FOREIGN KEY (registrado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB;

-- ============ 4. CONTRATOS ============
CREATE TABLE proveedores (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ruc CHAR(11) NOT NULL,
  razon_social VARCHAR(250) NOT NULL,
  correo VARCHAR(254),
  telefono VARCHAR(30),
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT uq_proveedores_ruc UNIQUE (ruc),
  CONSTRAINT ck_proveedores_ruc CHECK (ruc REGEXP '^(10|15|16|17|20)[0-9]{9}$')
) ENGINE=InnoDB;

CREATE TABLE contratos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entidad_id BIGINT UNSIGNED NOT NULL,
  obra_id BIGINT UNSIGNED NOT NULL,
  tipo ENUM('EJECUCION','SUPERVISION','OTRO') NOT NULL,
  numero VARCHAR(80) NOT NULL,
  contratista VARCHAR(250) NOT NULL COMMENT 'Empresa o nombre del consorcio',
  monto_original DECIMAL(18,2) NOT NULL,
  plazo_dias INT UNSIGNED NOT NULL,
  fecha_firma DATE NOT NULL,
  estado ENUM('VIGENTE','CULMINADO','LIQUIDADO','RESUELTO','NULO') NOT NULL DEFAULT 'VIGENTE',
  CONSTRAINT uq_contratos_numero UNIQUE (entidad_id, numero),
  CONSTRAINT uq_contratos_obra UNIQUE (obra_id, id),
  CONSTRAINT ck_contratos_valores CHECK (monto_original > 0 AND plazo_dias > 0),
  CONSTRAINT fk_contratos_obra FOREIGN KEY (entidad_id, obra_id) REFERENCES obras (entidad_id, id)
) ENGINE=InnoDB;

-- Una fila al 100 % si es empresa única; varias si es consorcio (validar que sumen 100)
CREATE TABLE contrato_participantes (
  contrato_id BIGINT UNSIGNED NOT NULL,
  proveedor_id BIGINT UNSIGNED NOT NULL,
  porcentaje DECIMAL(5,2) NOT NULL DEFAULT 100,
  PRIMARY KEY (contrato_id, proveedor_id),
  CONSTRAINT ck_contpart_porcentaje CHECK (porcentaje > 0 AND porcentaje <= 100),
  CONSTRAINT fk_contpart_contrato FOREIGN KEY (contrato_id) REFERENCES contratos (id),
  CONSTRAINT fk_contpart_proveedor FOREIGN KEY (proveedor_id) REFERENCES proveedores (id)
) ENGINE=InnoDB;

-- contrato_id queda en NULL cuando la obra es por administración directa.
-- monto siempre es positivo: el tipo define si suma o resta.
CREATE TABLE modificaciones (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  obra_id BIGINT UNSIGNED NOT NULL,
  contrato_id BIGINT UNSIGNED NULL,
  tipo ENUM('ADICIONAL','DEDUCTIVO','AMPLIACION_PLAZO') NOT NULL,
  numero SMALLINT UNSIGNED NOT NULL,
  monto DECIMAL(18,2) NOT NULL DEFAULT 0,
  dias INT UNSIGNED NOT NULL DEFAULT 0,
  sustento TEXT NOT NULL,
  estado ENUM('EN_TRAMITE','APROBADA','DENEGADA') NOT NULL DEFAULT 'EN_TRAMITE',
  resolucion VARCHAR(100) NULL,
  fecha_resolucion DATE NULL,
  CONSTRAINT ck_modif_valores CHECK (monto >= 0 AND
    ((tipo = 'AMPLIACION_PLAZO' AND dias > 0 AND monto = 0) OR (tipo <> 'AMPLIACION_PLAZO' AND monto > 0 AND dias = 0))),
  CONSTRAINT ck_modif_resolucion CHECK (estado <> 'APROBADA' OR (resolucion IS NOT NULL AND fecha_resolucion IS NOT NULL)),
  INDEX ix_modif_contrato (contrato_id, estado, tipo),
  CONSTRAINT fk_modif_obra FOREIGN KEY (obra_id) REFERENCES obras (id),
  CONSTRAINT fk_modif_contrato FOREIGN KEY (obra_id, contrato_id) REFERENCES contratos (obra_id, id)
) ENGINE=InnoDB;

CREATE TABLE valorizaciones (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contrato_id BIGINT UNSIGNED NOT NULL,
  numero SMALLINT UNSIGNED NOT NULL,
  periodo DATE NOT NULL COMMENT 'Primer día del mes',
  monto_bruto DECIMAL(18,2) NOT NULL,
  reajuste DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Puede ser negativo',
  amortizacion_adelantos DECIMAL(18,2) NOT NULL DEFAULT 0,
  penalidades DECIMAL(18,2) NOT NULL DEFAULT 0,
  otras_deducciones DECIMAL(18,2) NOT NULL DEFAULT 0,
  monto_neto DECIMAL(18,2) GENERATED ALWAYS AS
    (monto_bruto + reajuste - amortizacion_adelantos - penalidades - otras_deducciones) STORED COMMENT 'Sin IGV',
  estado ENUM('BORRADOR','PRESENTADA','OBSERVADA','APROBADA','PAGADA','ANULADA') NOT NULL DEFAULT 'BORRADOR',
  aprobado_por BIGINT UNSIGNED NULL,
  aprobado_en DATETIME NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_valorizaciones_numero UNIQUE (contrato_id, numero),
  CONSTRAINT ck_valorizaciones_periodo CHECK (DAYOFMONTH(periodo) = 1),
  CONSTRAINT ck_valorizaciones_montos CHECK (monto_bruto >= 0 AND amortizacion_adelantos >= 0 AND penalidades >= 0 AND otras_deducciones >= 0),
  CONSTRAINT ck_valorizaciones_aprobacion CHECK (estado NOT IN ('APROBADA','PAGADA') OR (aprobado_por IS NOT NULL AND aprobado_en IS NOT NULL)),
  CONSTRAINT fk_valorizaciones_contrato FOREIGN KEY (contrato_id) REFERENCES contratos (id),
  CONSTRAINT fk_valorizaciones_aprobador FOREIGN KEY (aprobado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB;

CREATE TABLE cartas_fianza (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contrato_id BIGINT UNSIGNED NOT NULL,
  tipo ENUM('FIEL_CUMPLIMIENTO','ADELANTO_DIRECTO','ADELANTO_MATERIALES','OTRA') NOT NULL,
  numero VARCHAR(80) NOT NULL,
  emisor VARCHAR(200) NOT NULL,
  monto DECIMAL(18,2) NOT NULL,
  fecha_emision DATE NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  estado ENUM('VIGENTE','RENOVADA','DEVUELTA','EJECUTADA') NOT NULL DEFAULT 'VIGENTE',
  CONSTRAINT uq_fianzas_numero UNIQUE (emisor, numero),
  CONSTRAINT ck_fianzas_valores CHECK (monto > 0 AND fecha_vencimiento >= fecha_emision),
  INDEX ix_fianzas_vencimiento (estado, fecha_vencimiento),
  CONSTRAINT fk_fianzas_contrato FOREIGN KEY (contrato_id) REFERENCES contratos (id)
) ENGINE=InnoDB;

-- ============ 5. DOCUMENTOS Y AUDITORÍA ============
CREATE TABLE documentos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  obra_id BIGINT UNSIGNED NOT NULL,
  tipo VARCHAR(50) NOT NULL,
  nombre VARCHAR(250) NOT NULL,
  ruta VARCHAR(500) NOT NULL COMMENT 'El archivo se guarda fuera de la base',
  sha256 CHAR(64) NOT NULL,
  subido_por BIGINT UNSIGNED NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_documentos_obra FOREIGN KEY (obra_id) REFERENCES obras (id),
  CONSTRAINT fk_documentos_usuario FOREIGN KEY (subido_por) REFERENCES usuarios (id)
) ENGINE=InnoDB;

-- La llena la aplicación. No guardar password_hash en antes/despues.
CREATE TABLE auditoria (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entidad_id BIGINT UNSIGNED NULL,
  usuario_id BIGINT UNSIGNED NULL,
  accion VARCHAR(40) NOT NULL,
  tabla VARCHAR(64) NOT NULL,
  registro_id VARCHAR(100) NULL,
  antes JSON NULL,
  despues JSON NULL,
  ip VARCHAR(45) NULL,
  creado_en DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  INDEX ix_auditoria_registro (tabla, registro_id, creado_en),
  CONSTRAINT fk_auditoria_entidad FOREIGN KEY (entidad_id) REFERENCES entidades (id),
  CONSTRAINT fk_auditoria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;

-- ============ 6. VISTA: montos y plazos vigentes por contrato ============
CREATE VIEW v_contratos_resumen AS
SELECT c.id AS contrato_id, c.entidad_id, c.obra_id, c.numero, c.contratista, c.monto_original,
  c.monto_original + COALESCE(m.neto, 0) AS monto_vigente,
  c.plazo_dias + COALESCE(m.dias, 0) AS plazo_vigente,
  COALESCE(v.bruto, 0) AS valorizado_aprobado,
  ROUND(100 * COALESCE(v.bruto, 0) / NULLIF(c.monto_original + COALESCE(m.neto, 0), 0), 2) AS porcentaje_valorizado
FROM contratos c
LEFT JOIN (
  SELECT contrato_id, SUM(CASE tipo WHEN 'ADICIONAL' THEN monto WHEN 'DEDUCTIVO' THEN -monto ELSE 0 END) AS neto, SUM(dias) AS dias
  FROM modificaciones WHERE estado = 'APROBADA' AND contrato_id IS NOT NULL GROUP BY contrato_id
) m ON m.contrato_id = c.id
LEFT JOIN (
  SELECT contrato_id, SUM(monto_bruto) AS bruto
  FROM valorizaciones WHERE estado IN ('APROBADA','PAGADA') GROUP BY contrato_id
) v ON v.contrato_id = c.id;

-- ============ 7. DATOS INICIALES (DESARROLLO) ============
START TRANSACTION;

-- RUC ficticio: reemplazar por el real
INSERT INTO entidades (id, ruc, nombre, tipo) VALUES (1, '20000000001', 'Entidad de Desarrollo', 'OTRA');

INSERT INTO areas (id, entidad_id, area_padre_id, codigo, nombre) VALUES
(1, 1, NULL, 'GI', 'Gerencia de Infraestructura'),
(2, 1, 1, 'SGO', 'Subgerencia de Obras');

INSERT INTO roles (codigo, nombre) VALUES
('ADMINISTRADOR', 'Administrador'), ('GESTOR_OBRAS', 'Gestor de obras'),
('SUPERVISOR', 'Supervisor o inspector'), ('CONSULTA', 'Solo consulta');

INSERT INTO modulos (codigo, nombre, ver, registrar, editar, aprobar, gestionar) VALUES
('usuarios', 'Usuarios y roles', 0, 0, 0, 0, 1),
('obras', 'Obras', 1, 0, 1, 0, 0),
('contratos', 'Contratos', 0, 0, 1, 0, 0),
('avances', 'Avances de obra', 0, 1, 0, 0, 0),
('valorizaciones', 'Valorizaciones', 0, 1, 0, 1, 0),
('auditoria', 'Auditoría', 1, 0, 0, 0, 0);

INSERT INTO permisos (codigo, descripcion) VALUES
('usuarios.gestionar', 'Crear y modificar usuarios y roles'),
('obras.ver', 'Consultar obras y contratos'),
('obras.editar', 'Registrar y modificar obras'),
('contratos.editar', 'Registrar contratos, modificaciones y fianzas'),
('avances.registrar', 'Registrar avances de obra'),
('valorizaciones.registrar', 'Registrar valorizaciones'),
('valorizaciones.aprobar', 'Aprobar valorizaciones'),
('auditoria.ver', 'Consultar auditoría');

INSERT INTO roles_permisos (rol_codigo, permiso_codigo)
SELECT 'ADMINISTRADOR', codigo FROM permisos;
INSERT INTO roles_permisos (rol_codigo, permiso_codigo) VALUES
('GESTOR_OBRAS', 'obras.ver'), ('GESTOR_OBRAS', 'obras.editar'), ('GESTOR_OBRAS', 'contratos.editar'),
('GESTOR_OBRAS', 'avances.registrar'), ('GESTOR_OBRAS', 'valorizaciones.registrar'),
('SUPERVISOR', 'obras.ver'), ('SUPERVISOR', 'avances.registrar'), ('SUPERVISOR', 'valorizaciones.aprobar'),
('CONSULTA', 'obras.ver');

-- Usuario conservado del sistema viejo (admin). Clave SOLO de desarrollo: SigopDev.2026
INSERT INTO usuarios (id, documento, nombres, apellidos, correo, password_hash) VALUES
(1, '72703963', 'Franco Javier', 'Gutierrez Tamayo', 'francofr8000@gmail.com', '$2y$12$V58c347J4hsohe3n9eomNuYZzU96PEMYQ4AycD3NwNrahtl1uRVxy');
INSERT INTO usuarios_entidad (entidad_id, usuario_id) VALUES (1, 1);
INSERT INTO usuarios_roles (entidad_id, usuario_id, rol_codigo) VALUES (1, 1, 'ADMINISTRADOR');

COMMIT;