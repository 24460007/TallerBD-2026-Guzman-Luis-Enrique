<?php
// procesar.php - Operaciones INSERT, UPDATE y DELETE parametrizadas (PHP 8 + PDO)
require_once 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$accion = $_POST['accion'] ?? '';

try {
    switch ($accion) {

        // 1. CATEGORÍAS (INSERT / DELETE)
        case 'insertar_categoria':
            $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (:nombre, :descripcion)");
            $stmt->execute([
                ':nombre'      => trim($_POST['nombre']),
                ':descripcion' => !empty($_POST['descripcion']) ? trim($_POST['descripcion']) : null
            ]);
            header('Location: index.php?msg=Categoría registrada correctamente#categorias');
            break;

        case 'eliminar_categoria':
            $stmt = $pdo->prepare("DELETE FROM categorias WHERE id_categoria = :id");
            $stmt->execute([':id' => (int)$_POST['id_categoria']]);
            header('Location: index.php?msg=Categoría eliminada#categorias');
            break;

        // 2. ENCARGADOS (INSERT / DELETE)
        case 'insertar_encargado':
            $stmt = $pdo->prepare("INSERT INTO encargados (numero_empleado, nombre, usuario_sistema, contrasena, rol, activo)
                                   VALUES (:numero_empleado, :nombre, :usuario_sistema, :contrasena, :rol, :activo)");
            $stmt->execute([
                ':numero_empleado' => trim($_POST['numero_empleado']),
                ':nombre'          => trim($_POST['nombre']),
                ':usuario_sistema' => trim($_POST['usuario_sistema']),
                ':contrasena'      => password_hash($_POST['contrasena'], PASSWORD_DEFAULT),
                ':rol'             => $_POST['rol'] ?? 'administrador',
                ':activo'          => isset($_POST['activo']) ? 1 : 0
            ]);
            header('Location: index.php?msg=Encargado registrado correctamente#encargados');
            break;

        case 'eliminar_encargado':
            $stmt = $pdo->prepare("DELETE FROM encargados WHERE id_encargado = :id");
            $stmt->execute([':id' => (int)$_POST['id_encargado']]);
            header('Location: index.php?msg=Encargado eliminado#encargados');
            break;

        // 3. SOLICITANTES (INSERT / UPDATE / DELETE)
        case 'insertar_solicitante':
            $stmt = $pdo->prepare("INSERT INTO solicitantes (numero_institucional, nombre, departamento, telefono, correo, activo)
                                   VALUES (:numero_institucional, :nombre, :departamento, :telefono, :correo, :activo)");
            $stmt->execute([
                ':numero_institucional' => trim($_POST['numero_institucional']),
                ':nombre'               => trim($_POST['nombre']),
                ':departamento'         => trim($_POST['departamento']),
                ':telefono'             => !empty($_POST['telefono']) ? trim($_POST['telefono']) : null,
                ':correo'               => !empty($_POST['correo']) ? trim($_POST['correo']) : null,
                ':activo'               => isset($_POST['activo']) ? 1 : 0
            ]);
            header('Location: index.php?msg=Solicitante registrado correctamente#solicitantes');
            break;

        case 'toggle_solicitante':
            $stmt = $pdo->prepare("UPDATE solicitantes SET activo = IF(activo = 1, 0, 1) WHERE id_solicitante = :id");
            $stmt->execute([':id' => (int)$_POST['id_solicitante']]);
            header('Location: index.php?msg=Estado del solicitante actualizado#solicitantes');
            break;

        case 'eliminar_solicitante':
            $stmt = $pdo->prepare("DELETE FROM solicitantes WHERE id_solicitante = :id");
            $stmt->execute([':id' => (int)$_POST['id_solicitante']]);
            header('Location: index.php?msg=Solicitante eliminado#solicitantes');
            break;

        // 4. EQUIPOS (INSERT / UPDATE / DELETE)
        case 'insertar_equipo':
            $stmt = $pdo->prepare("INSERT INTO equipos (numero_inventario, id_categoria, descripcion, marca, modelo, numero_serie, condicion_actual, disponibilidad)
                                   VALUES (:numero_inventario, :id_categoria, :descripcion, :marca, :modelo, :numero_serie, :condicion_actual, :disponibilidad)");
            $stmt->execute([
                ':numero_inventario' => trim($_POST['numero_inventario']),
                ':id_categoria'      => (int)$_POST['id_categoria'],
                ':descripcion'       => trim($_POST['descripcion']),
                ':marca'             => trim($_POST['marca']),
                ':modelo'            => trim($_POST['modelo']),
                ':numero_serie'      => !empty($_POST['numero_serie']) ? trim($_POST['numero_serie']) : null,
                ':condicion_actual'  => $_POST['condicion_actual'] ?? 'buena',
                ':disponibilidad'    => $_POST['disponibilidad'] ?? 'disponible'
            ]);
            header('Location: index.php?msg=Equipo registrado correctamente#equipos');
            break;

        case 'actualizar_estado_equipo':
            $stmt = $pdo->prepare("UPDATE equipos SET disponibilidad = :disponibilidad WHERE id_equipo = :id");
            $stmt->execute([
                ':disponibilidad' => $_POST['disponibilidad'],
                ':id'             => (int)$_POST['id_equipo']
            ]);
            header('Location: index.php?msg=Disponibilidad del equipo actualizada#equipos');
            break;

        case 'eliminar_equipo':
            $stmt = $pdo->prepare("DELETE FROM equipos WHERE id_equipo = :id");
            $stmt->execute([':id' => (int)$_POST['id_equipo']]);
            header('Location: index.php?msg=Equipo eliminado#equipos');
            break;

        // 5. PRÉSTAMOS Y DEVOLUCIONES (INSERT / UPDATE / DELETE)
        case 'insertar_prestamo':
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO prestamos (id_equipo, id_solicitante, id_encargado_entrega, fecha_devolucion_prevista, estado_prestamo, condicion_entrega)
                                   VALUES (:id_equipo, :id_solicitante, :id_encargado_entrega, :fecha_devolucion_prevista, 'activo', :condicion_entrega)");
            $stmt->execute([
                ':id_equipo'                 => (int)$_POST['id_equipo'],
                ':id_solicitante'            => (int)$_POST['id_solicitante'],
                ':id_encargado_entrega'      => (int)$_POST['id_encargado_entrega'],
                ':fecha_devolucion_prevista' => $_POST['fecha_devolucion_prevista'],
                ':condicion_entrega'         => $_POST['condicion_entrega']
            ]);

            $stmtEq = $pdo->prepare("UPDATE equipos SET disponibilidad = 'prestado' WHERE id_equipo = :id_equipo");
            $stmtEq->execute([':id_equipo' => (int)$_POST['id_equipo']]);

            $pdo->commit();
            header('Location: index.php?msg=Préstamo registrado y equipo marcado como prestado#prestamos');
            break;

        case 'registrar_devolucion':
            $pdo->beginTransaction();

            $stmtFind = $pdo->prepare("SELECT id_equipo FROM prestamos WHERE id_prestamo = :id_prestamo");
            $stmtFind->execute([':id_prestamo' => (int)$_POST['id_prestamo']]);
            $prestamo = $stmtFind->fetch();

            if ($prestamo) {
                $stmt = $pdo->prepare("UPDATE prestamos
                                       SET id_encargado_recepcion = :id_encargado_recepcion,
                                           fecha_devolucion_real = :fecha_devolucion_real,
                                           estado_prestamo = 'devuelto',
                                           condicion_devolucion = :condicion_devolucion,
                                           observaciones_devolucion = :observaciones_devolucion
                                       WHERE id_prestamo = :id_prestamo");
                $stmt->execute([
                    ':id_encargado_recepcion'   => (int)$_POST['id_encargado_recepcion'],
                    ':fecha_devolucion_real'    => $_POST['fecha_devolucion_real'],
                    ':condicion_devolucion'     => $_POST['condicion_devolucion'],
                    ':observaciones_devolucion' => !empty($_POST['observaciones_devolucion']) ? trim($_POST['observaciones_devolucion']) : null,
                    ':id_prestamo'              => (int)$_POST['id_prestamo']
                ]);

                $stmtEq = $pdo->prepare("UPDATE equipos SET disponibilidad = 'disponible', condicion_actual = :condicion WHERE id_equipo = :id_equipo");
                $stmtEq->execute([
                    ':condicion' => $_POST['condicion_devolucion'],
                    ':id_equipo' => $prestamo['id_equipo']
                ]);
            }

            $pdo->commit();
            header('Location: index.php?msg=Devolución registrada y equipo disponible nuevamente#prestamos');
            break;

        case 'eliminar_prestamo':
            $stmt = $pdo->prepare("DELETE FROM prestamos WHERE id_prestamo = :id");
            $stmt->execute([':id' => (int)$_POST['id_prestamo']]);
            header('Location: index.php?msg=Registro de préstamo eliminado#prestamos');
            break;

        default:
            header('Location: index.php');
            break;
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $errorMsg = urlencode("Error SQL: " . $e->getMessage());
    header("Location: index.php?err=$errorMsg");
}
exit;
?>