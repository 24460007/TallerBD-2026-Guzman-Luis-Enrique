-- ============================================================================
-- PROYECTO: Sistema de Control de Aparatos Tecnológicos (SistemaControl)
-- ENTREGABLE B: Reconstrucción completa de Base de Datos (MariaDB 11.8.6)
-- ============================================================================

DROP DATABASE IF EXISTS sistemacontrol;

CREATE DATABASE sistemacontrol
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE sistemacontrol;

-- ============================================================================
-- 1. ESTRUCTURA DE TABLAS Y RELACIONES (DDL)
-- ============================================================================

CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(100) NULL
) ENGINE=InnoDB;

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
    CONSTRAINT fk_equipos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE solicitantes (
    id_solicitante INT AUTO_INCREMENT PRIMARY KEY,
    numero_institucional VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    departamento VARCHAR(80) NOT NULL,
    telefono VARCHAR(50) NULL,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB;

CREATE TABLE encargados (
    id_encargado INT AUTO_INCREMENT PRIMARY KEY,
    numero_empleado VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB;

CREATE TABLE prestamos (
    id_prestamo INT AUTO_INCREMENT PRIMARY KEY,
    id_equipo INT NOT NULL,
    id_solicitante INT NOT NULL,
    id_encargado_entrega INT NOT NULL,
    id_encargado_recepcion INT NULL,
    fecha_prestamo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_devolucion DATETIME NOT NULL,
    fecha_devolucion_real DATETIME NULL,
    condicion_entrega ENUM('excelente', 'buena', 'regular', 'con_detalles') NOT NULL,
    condicion_devolucion ENUM('excelente', 'buena', 'regular', 'con_detalles') NULL,
    observaciones_devolucion VARCHAR(100) NULL,
    estado ENUM('activo', 'devuelto', 'vencido') NOT NULL DEFAULT 'activo',
    CONSTRAINT fk_prestamo_equipo
        FOREIGN KEY (id_equipo) REFERENCES equipos(id_equipo)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_prestamo_solicitante
        FOREIGN KEY (id_solicitante) REFERENCES solicitantes(id_solicitante)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_prestamo_encargado_entrega
        FOREIGN KEY (id_encargado_entrega) REFERENCES encargados(id_encargado)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_prestamo_encargado_recepcion
        FOREIGN KEY (id_encargado_recepcion) REFERENCES encargados(id_encargado)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
-- 2. TRIGGERS DE REGLAS DE NEGOCIO E INTEGRIDAD
-- ============================================================================

DELIMITER //

CREATE TRIGGER validar_disponibilidad_prestamo
BEFORE INSERT ON prestamos
FOR EACH ROW
BEGIN
    DECLARE v_disponibilidad VARCHAR(20);
    DECLARE v_estado_solicitante VARCHAR(20);

    SELECT estado INTO v_estado_solicitante
    FROM solicitantes
    WHERE id_solicitante = NEW.id_solicitante;

    IF v_estado_solicitante <> 'activo' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: El solicitante se encuentra inactivo y no puede solicitar equipos.';
    END IF;

    IF NEW.estado IN ('activo', 'vencido') THEN
        SELECT disponibilidad INTO v_disponibilidad
        FROM equipos
        WHERE id_equipo = NEW.id_equipo;

        IF v_disponibilidad <> 'disponible' THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error: El equipo no está disponible para préstamo.';
        END IF;
    END IF;
END //

CREATE TRIGGER marcar_equipo_prestado
AFTER INSERT ON prestamos
FOR EACH ROW
BEGIN
    IF NEW.estado IN ('activo', 'vencido') THEN
        UPDATE equipos
        SET disponibilidad = 'prestado'
        WHERE id_equipo = NEW.id_equipo;
    END IF;
END //

CREATE TRIGGER liberar_equipo_devuelto
AFTER UPDATE ON prestamos
FOR EACH ROW
BEGIN
    IF OLD.estado <> 'devuelto' AND NEW.estado = 'devuelto' THEN
        UPDATE equipos
        SET 
            condicion_actual = COALESCE(NEW.condicion_devolucion, condicion_actual),
            disponibilidad = CASE 
                WHEN NEW.condicion_devolucion = 'con_detalles' THEN 'mantenimiento'
                ELSE 'disponible'
            END
        WHERE id_equipo = NEW.id_equipo;
    END IF;
END //

DELIMITER ;

-- ============================================================================
-- 3. FUNCIÓN ALMACENADA
-- ============================================================================

DELIMITER //

CREATE FUNCTION fn_total_prestamos_equipo(p_id_equipo INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total INT DEFAULT 0;
    SELECT COUNT(*) INTO v_total
    FROM prestamos
    WHERE id_equipo = p_id_equipo;
    RETURN v_total;
END //

DELIMITER ;

-- ============================================================================
-- 4. PROCEDIMIENTO ALMACENADO
-- ============================================================================

DELIMITER //

CREATE PROCEDURE sp_registrar_devolucion(
    IN p_id_prestamo INT,
    IN p_id_encargado_recepcion INT,
    IN p_condicion_devolucion ENUM('excelente', 'buena', 'regular', 'con_detalles'),
    IN p_observaciones VARCHAR(100)
)
BEGIN
    DECLARE v_estado_actual VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT estado INTO v_estado_actual
    FROM prestamos
    WHERE id_prestamo = p_id_prestamo
    FOR UPDATE;

    IF v_estado_actual IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: El folio de préstamo no existe.';
    ELSEIF v_estado_actual = 'devuelto' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: Este préstamo ya fue devuelto previamente.';
    END IF;

    UPDATE prestamos
    SET id_encargado_recepcion = p_id_encargado_recepcion,
        fecha_devolucion_real = NOW(),
        condicion_devolucion = p_condicion_devolucion,
        observaciones_devolucion = p_observaciones,
        estado = 'devuelto'
    WHERE id_prestamo = p_id_prestamo;

    COMMIT;
END //

DELIMITER ;

-- ============================================================================
-- 5. DATOS INICIALES DE PRUEBA (DML)
-- ============================================================================

INSERT INTO categorias (nombre, descripcion) VALUES
('Laptops', 'Computadoras portátiles para docentes y personal'),
('Proyectores', 'Proyectores multimedia para aulas y salas'),
('Audio', 'Micrófonos, bocinas y mezcladoras para eventos y aulas'),
('Accesorios', 'Cables HDMI, adaptadores, extensiones y controles remotos');

INSERT INTO solicitantes (numero_institucional, nombre, departamento, telefono, estado) VALUES
('EMP-101', 'Carlos Mendoza', 'Sistemas', '3121234567', 'activo'),
('EMP-102', 'Laura Gomez', 'Administracion', '3129876543', 'activo'),
('EMP-103', 'Carlos Real', 'Finanzas', '3129890830', 'inactivo'),
('EMP-104', 'Ana Sofia Torres', 'Ingenieria Industrial', '3121457890', 'activo'),
('ALU-201', 'Diego Ramirez', 'Ingenieria en Sistemas', '3121983421', 'activo');

INSERT INTO encargados (numero_empleado, nombre, usuario, contrasena, estado) VALUES
('SOP-01', 'Ana Torres', 'atorres', 'prueba_123', 'activo'),
('SOP-02', 'Luis Ramirez', 'lramirez', 'prueba_123', 'inactivo'),
('SOP-03', 'Mariana Vega', 'mvega', 'prueba_123', 'activo'),
('SOP-04', 'Roberto Castillo', 'rcastillo', 'prueba_123', 'activo');

INSERT INTO equipos (numero_inventario, id_categoria, descripcion, marca, modelo, numero_serie, condicion_actual, disponibilidad) VALUES
('INV-001', 1, 'Laptop Dell Latitude 14', 'Dell', 'Latitude 5420', 'SN-DELL-01', 'excelente', 'disponible'),
('INV-002', 1, 'Laptop HP ProBook', 'HP', 'ProBook 450', 'SN-HP-02', 'buena', 'disponible'),
('INV-003', 2, 'Proyector Epson HD', 'Epson', 'PowerLite X49', 'SN-EPS-03', 'buena', 'disponible'),
('INV-004', 2, 'Proyector BenQ', 'BenQ', 'MS550', 'SN-BENQ-04', 'con_detalles', 'mantenimiento'),
('INV-005', 3, 'Microfono Inalambrico Dual', 'Shure', 'BLX288/PG58', 'SN-SHU-05', 'excelente', 'disponible'),
('INV-006', 4, 'Adaptador Multipuerto USB-C a HDMI', 'Ugreen', 'CM511', 'SN-UGR-06', 'buena', 'disponible');

INSERT INTO prestamos (id_equipo, id_solicitante, id_encargado_entrega, id_encargado_recepcion, fecha_prestamo, fecha_devolucion, fecha_devolucion_real, condicion_entrega, condicion_devolucion, observaciones_devolucion, estado) VALUES
(1, 1, 1, 2, '2026-11-20 09:00:00', '2026-11-22 18:00:00', '2026-11-22 16:30:00', 'excelente', 'excelente', 'Entregado sin problemas con cargador', 'devuelto'),
(2, 2, 1, NULL, '2026-12-06 10:00:00', '2026-12-10 18:00:00', NULL, 'buena', NULL, NULL, 'activo'),
(3, 1, 2, NULL, '2026-12-01 08:30:00', '2026-12-03 14:00:00', NULL, 'buena', NULL, NULL, 'vencido'),
(5, 1, 1, 2, '2026-11-25 11:00:00', '2026-11-27 17:00:00', '2026-11-27 16:45:00', 'buena', 'excelente', 'Devuelto en perfecto estado', 'devuelto'),
(6, 2, 3, 1, '2026-12-02 09:00:00', '2026-12-04 15:00:00', '2026-12-04 14:20:00', 'excelente', 'excelente', 'Kit completo en estuche original', 'devuelto');

-- ============================================================================
-- 6. CONSULTAS Y OPERACIONES REQUERIDAS
-- ============================================================================

-- El personal del departamento necesita consultar fácilmente la información registrada. -- -------
-- Como mínimo, queremos obtener: ------
-- 1. Un listado general de los equipos registrados y su situación actual. 

SELECT *
FROM equipos
INNER JOIN categorias ON equipos.id_categoria = categorias.id_categoria;



-- 2. Una relación de los equipos que se encuentran disponibles. 

SELECT *
FROM equipos
INNER JOIN categorias ON equipos.id_categoria = categorias.id_categoria
WHERE equipos.disponibilidad = 'disponible';


-- 3. Una relación de los préstamos que continúan activos, indicando quién tiene cada  equipo. 

SELECT *
FROM prestamos
INNER JOIN equipos ON prestamos.id_equipo = equipos.id_equipo
INNER JOIN solicitantes ON prestamos.id_solicitante = solicitantes.id_solicitante
WHERE prestamos.estado = 'activo';

-- -----4. Los préstamos cuya fecha prevista de devolución ya venció.

SELECT *
FROM prestamos
INNER JOIN equipos ON prestamos.id_equipo = equipos.id_equipo
INNER JOIN solicitantes ON prestamos.id_solicitante = solicitantes.id_solicitante
WHERE prestamos.estado = 'vencido';
  
  -- 5. El historial de préstamos de una persona o de un equipo determinado. 
-- Historial de una persona 
SELECT *
FROM prestamos
INNER JOIN equipos ON prestamos.id_equipo = equipos.id_equipo
INNER JOIN solicitantes ON prestamos.id_solicitante = solicitantes.id_solicitante
WHERE solicitantes.numero_institucional = 'EMP-101';



-- Historial de un equipo
SELECT *
FROM prestamos
INNER JOIN equipos ON prestamos.id_equipo = equipos.id_equipo
INNER JOIN solicitantes ON prestamos.id_solicitante = solicitantes.id_solicitante
WHERE equipos.numero_inventario = 'INV-001';
-- ============================================================================
-- 7. PRUEBAS DE TRANSACCIONES (COMMIT Y ROLLBACK)
-- ============================================================================

-- Prueba A: Transacción exitosa con COMMIT
START TRANSACTION;
INSERT INTO prestamos (id_equipo, id_solicitante, id_encargado_entrega, fecha_devolucion, condicion_entrega)
VALUES (1, 4, 1, '2026-12-20 18:00:00', 'excelente');
COMMIT;

-- Prueba B: Transacción revertida con ROLLBACK
START TRANSACTION;
UPDATE equipos SET disponibilidad = 'baja' WHERE id_equipo = 6;
ROLLBACK;