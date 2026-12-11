<?php
// Activa el tipado estricto y carga la conexión PDO ($pdo) con cabecera JSON
declare(strict_types=1);
require_once 'conexion.php';

// Detecta el verbo HTTP enviado desde js/app.js (GET o POST)
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    // =========================================================
    // 1. CONSULTA DEL HISTORIAL DE PRÉSTAMOS (GET)
    // =========================================================
    if ($metodo === 'GET') {
        // Une préstamos con equipos, solicitantes y encargados (entrega y recepción)
        // Se usa LEFT JOIN en encargado_recepcion porque está en NULL mientras el préstamo sigue activo
        $sql = "SELECT p.*,
                       e.numero_inventario, e.marca, e.modelo,
                       s.nombre AS nombre_solicitante, s.numero_institucional,
                       ee.nombre AS nombre_encargado_entrega,
                       er.nombre AS nombre_encargado_recepcion
                FROM prestamos p
                INNER JOIN equipos e ON p.id_equipo = e.id_equipo
                INNER JOIN solicitantes s ON p.id_solicitante = s.id_solicitante
                INNER JOIN encargados ee ON p.id_encargado_entrega = ee.id_encargado
                LEFT JOIN encargados er ON p.id_encargado_recepcion = er.id_encargado
                ORDER BY p.id_prestamo DESC";

        $stmt = $pdo->query($sql);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);

    // =========================================================
    // 2. REGISTRO DE SALIDAS Y DEVOLUCIONES (POST)
    // =========================================================
    } elseif ($metodo === 'POST') {
        // Decodifica el cuerpo JSON enviado por fetch() (o $_POST como respaldo)
        $datos = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $accion = $datos['accion'] ?? 'crear';

        if ($accion === 'devolver') {
            // Actualiza el préstamo con los datos de recepción y cambia su estado a 'devuelto'
            // Al guardar fecha_devolucion_real, el trigger 'liberar_equipo_devuelto' cambia el equipo a 'disponible'
            $stmt = $pdo->prepare("UPDATE prestamos
                                   SET id_encargado_recepcion = :id_encargado_recepcion,
                                       fecha_devolucion_real = :fecha_devolucion_real,
                                       condicion_devolucion = :condicion_devolucion,
                                       observaciones_devolucion = :observaciones_devolucion,
                                       estado = 'devuelto'
                                   WHERE id_prestamo = :id_prestamo");
            $stmt->execute([
                ':id_encargado_recepcion'   => (int)$datos['id_encargado_recepcion'],
                ':fecha_devolucion_real'    => $datos['fecha_devolucion_real'],
                ':condicion_devolucion'     => $datos['condicion_devolucion'],
                ':observaciones_devolucion' => !empty($datos['observaciones_devolucion']) ? trim($datos['observaciones_devolucion']) : null,
                ':id_prestamo'              => (int)$datos['id_prestamo']
            ]);
            echo json_encode(['ok' => true, 'mensaje' => 'Devolución registrada y equipo liberado por trigger']);
        } else {
            // Inserta un nuevo préstamo en estado 'activo' (fecha_prestamo toma CURRENT_TIMESTAMP por defecto)
            // Antes y después del INSERT actúan 'validar_disponibilidad_prestamo' y 'marcar_equipo_prestado'
            $stmt = $pdo->prepare("INSERT INTO prestamos (id_equipo, id_solicitante, id_encargado_entrega, fecha_devolucion, condicion_entrega, estado)
                                   VALUES (:id_equipo, :id_solicitante, :id_encargado_entrega, :fecha_devolucion, :condicion_entrega, 'activo')");
            $stmt->execute([
                ':id_equipo'            => (int)$datos['id_equipo'],
                ':id_solicitante'       => (int)$datos['id_solicitante'],
                ':id_encargado_entrega' => (int)$datos['id_encargado_entrega'],
                ':fecha_devolucion'     => $datos['fecha_devolucion'],
                ':condicion_entrega'    => $datos['condicion_entrega'] ?? 'buena'
            ]);
            echo json_encode(['ok' => true, 'mensaje' => 'Préstamo registrado y equipo marcado como prestado']);
        }
    }
} catch (PDOException $e) {
    http_response_code(400);
    // Captura limpia del error personalizado lanzado por SIGNAL SQLSTATE '45000' en el trigger de MariaDB
    $mensaje = ($e->getCode() === '45000')
        ? 'Validación de Base de Datos: El equipo no está disponible para préstamo.'
        : 'Error SQL: ' . $e->getMessage();
    echo json_encode(['ok' => false, 'mensaje' => $mensaje]);
}