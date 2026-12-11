-- ============================================================================
-- SCRIPT ADMINISTRATIVO DE USUARIOS, ROLES Y PRIVILEGIOS
-- Proyecto: SistemaControl (MariaDB 11.8.6)
-- Nota: Ejecutar con cuenta administrativa (root) tras importar base_datos.sql
-- ============================================================================

USE sistemacontrol;

-- 1. Creación de roles institucionales del sistema
CREATE ROLE IF NOT EXISTS 'rol_administrador';
CREATE ROLE IF NOT EXISTS 'rol_consulta';

-- 2. Asignación de privilegios mínimos necesarios (Principio de menor privilegio)
GRANT SELECT, INSERT, UPDATE, EXECUTE ON sistemacontrol.* TO 'rol_administrador';
GRANT SELECT ON sistemacontrol.* TO 'rol_consulta';

-- 3. Creación de usuarios de aplicación (sustituir contraseñas al desplegar)
CREATE USER IF NOT EXISTS 'encargado_admin'@'localhost' IDENTIFIED BY 'Cambiar_Password_Admin_2026!';
CREATE USER IF NOT EXISTS 'personal_consulta'@'localhost' IDENTIFIED BY 'Cambiar_Password_Consulta_2026!';

-- 4. Asignación de roles y configuración de rol predeterminado
GRANT 'rol_administrador' TO 'encargado_admin'@'localhost';
GRANT 'rol_consulta' TO 'personal_consulta'@'localhost';

SET DEFAULT ROLE 'rol_administrador' FOR 'encargado_admin'@'localhost';
SET DEFAULT ROLE 'rol_consulta' FOR 'personal_consulta'@'localhost';

FLUSH PRIVILEGES;

-- 5. Verificación de privilegios asignados
SHOW GRANTS FOR 'rol_administrador';
SHOW GRANTS FOR 'rol_consulta';