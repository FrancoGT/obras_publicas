-- Agrega la tabla modulos a una base ya creada, sin borrar datos. Ejecutar una sola vez, como root (README §6).
-- Las instalaciones nuevas no lo necesitan: ya está incluida en obras_publicas.sql.
SET NAMES utf8mb4;
USE sigop_arequipa;

CREATE TABLE modulos (
  codigo VARCHAR(40) PRIMARY KEY COMMENT 'Prefijo de sus permisos: modulo.accion',
  nombre VARCHAR(100) NOT NULL,
  ver BOOLEAN NOT NULL DEFAULT FALSE,
  registrar BOOLEAN NOT NULL DEFAULT FALSE,
  editar BOOLEAN NOT NULL DEFAULT FALSE,
  aprobar BOOLEAN NOT NULL DEFAULT FALSE,
  gestionar BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;

INSERT INTO modulos (codigo, nombre, ver, registrar, editar, aprobar, gestionar) VALUES
('usuarios', 'Usuarios y roles', 0, 0, 0, 0, 1),
('obras', 'Obras', 1, 0, 1, 0, 0),
('contratos', 'Contratos', 0, 0, 1, 0, 0),
('avances', 'Avances de obra', 0, 1, 0, 0, 0),
('valorizaciones', 'Valorizaciones', 0, 1, 0, 1, 0),
('auditoria', 'Auditoría', 1, 0, 0, 0, 0);
