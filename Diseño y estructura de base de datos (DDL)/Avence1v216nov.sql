-- ------------------------------------------------------------------------------------
--  Proyecto Sistema de control de aparatos tecnologicos  -----------------------------
--  Motor MariaDB, grafico Heidi  -----------------------------------------------------
--  Entrrga primer avanze Diseño de la base de datos(DDL)  ----------------------------
--  Fecha 16 noviembre 2026----------------------------------------------------------
-- ----------------------------------------------------------------------------------

CREATE DATABASE IF NOT EXISTS proyectoP
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE proyectoP;

-- ------------------------------------------------------------
 -- ---------------  Creacion de tablas  -----------------------
-- ---------------------------------------------------------------

 -- ------------------------------------------------------------------------
 --  ------  1.tabla de las categorias de equipo, para mayor normalizacion  -------
 -- -------------------------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(100) NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------
  --  2.Tabla de encargados  -----------------------------------
  -- --------------------------------------------------------------
CREATE TABLE encargados (
    id_encargado INT AUTO_INCREMENT PRIMARY KEY,
    numero_empleado VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    usuario_sistema VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(100) NOT NULL,
    rol ENUM('administrador', 'consulta') NOT NULL DEFAULT 'administrador',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------------------------------
  -- -----  3.Tabla Solicitante es el personal que solicita un equipo  ------------
-- ------------------------------------------------------------------------------------
CREATE TABLE solicitantes (
    id_solicitante INT AUTO_INCREMENT PRIMARY KEY,
    numero_institucional VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    departamento VARCHAR(100) NOT NULL,
    telefono VARCHAR(50) NULL,
    correo VARCHAR(100) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- -------------------------------------------------------------------------
-- ------- 4.Tabla de equipos controlado con numero inventario  ------------------
-- -------------------------------------------------------------------------

CREATE TABLE equipos (
    id_equipo INT AUTO_INCREMENT PRIMARY KEY,
    numero_inventario VARCHAR(50) NOT NULL UNIQUE,
    id_categoria INT NOT NULL,
    descripcion VARCHAR(100) NOT NULL,
    marca VARCHAR(50) NOT NULL,
    modelo VARCHAR(50) NOT NULL,
    numero_serie VARCHAR(50) NULL UNIQUE,
    condicion_actual ENUM('excelente', 'buena', 'regular', 'con_detalles') NOT NULL DEFAULT 'buena',
    disponibilidad ENUM('disponible', 'prestado', 'mantenimiento', 'baja') NOT NULL DEFAULT 'disponible',
    CONSTRAINT fk_equipos_categorias
        FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- ---  5.Tabla de prestamos y devoluciones------------------------  Aqui va el TRIGGER para ponerlo, investigar mas  ----------
-- --------------------------------------------------------------------

CREATE TABLE prestamos (
    id_prestamo INT AUTO_INCREMENT PRIMARY KEY,
    id_equipo INT NOT NULL,
    id_solicitante INT NOT NULL,
    id_encargado_entrega INT NOT NULL,
    id_encargado_recepcion INT NULL,
    fecha_prestamo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_devolucion_prevista DATETIME NOT NULL,
    fecha_devolucion_real DATETIME NULL,
    estado_prestamo ENUM('activo', 'devuelto', 'vencido') NOT NULL DEFAULT 'activo',
    condicion_entrega ENUM('excelente', 'buena', 'regular', 'con_detalles') NOT NULL,
   condicion_devolucion ENUM('excelente', 'buena', 'regular', 'con_detalles') NULL,
    observaciones_devolucion VARCHAR (100) NULL,
    CONSTRAINT fk_prestamos_equipo
        FOREIGN KEY (id_equipo) REFERENCES equipos(id_equipo)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_prestamos_solicitante
        FOREIGN KEY (id_solicitante) REFERENCES solicitantes(id_solicitante)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_prestamos_encargado_entrega
        FOREIGN KEY (id_encargado_entrega) REFERENCES encargados(id_encargado)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_prestamos_encargado_recepcion
        FOREIGN KEY (id_encargado_recepcion) REFERENCES encargados(id_encargado)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;
