<?php
// Activa el tipado estricto y carga la conexión PDO ($pdo) con cabecera JSON
declare(strict_types=1);
require_once 'conexion.php';

// Detecta el verbo HTTP enviado por fetch() (GET, POST o DELETE)
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    // =========================================================
    // 1. CONSULTA DE EQUIPOS (GET)
    // =========================================================
    if ($metodo === 'GET') {
        // Verifica si se pidió el filtro ?disponibles=1 (usado en prestamos.html)
        $soloDisponibles = isset($_GET['disponibles']) && $_GET['disponibles'] === '1';

        // Une cada equipo con su categoría para obtener 'nombre_categoria'
        $sql = "SELECT e.*, c.nombre AS nombre_categoria
                FROM equipos e
                INNER JOIN categorias c ON e.id_categoria = c.id_categoria";

        // Si el filtro está activo, limita la consulta únicamente a equipos disponibles
        if ($soloDisponibles) {
            $sql .= " WHERE e.disponibilidad = 'disponible'";
        }

        // Ordena del registro más reciente al más antiguo
        $sql .= " ORDER BY e.id_equipo DESC";

        $stmt = $pdo->query($sql);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);

    // =========================================================
    // 2. CREACIÓN Y CAMBIO DE DISPONIBILIDAD (POST)
    // =========================================================
    } elseif ($metodo === 'POST') {
        // Lee el cuerpo JSON enviado desde js/app.js (o $_POST como respaldo)
        $datos = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $accion = $datos['accion'] ?? 'crear';

        if ($accion === 'actualizar_disponibilidad') {
            // Actualiza únicamente la columna ENUM 'disponibilidad' desde el select de la tabla
            $stmt = $pdo->prepare("UPDATE equipos SET disponibilidad = :disponibilidad WHERE id_equipo = :id_equipo");
            $stmt->execute([
                ':disponibilidad' => $datos['disponibilidad'],
                ':id_equipo'      => (int)$datos['id_equipo']
            ]);
            echo json_encode(['ok' => true, 'mensaje' => 'Disponibilidad actualizada']);
        } else {
            // Inserta un nuevo equipo; si numero_serie viene vacío, guarda NULL en MariaDB
            $stmt = $pdo->prepare("INSERT INTO equipos (numero_inventario, id_categoria, descripcion, marca, modelo, numero_serie, condicion_actual, disponibilidad)
                                   VALUES (:numero_inventario, :id_categoria, :descripcion, :marca, :modelo, :numero_serie, :condicion_actual, :disponibilidad)");
            $stmt->execute([
                ':numero_inventario' => trim($datos['numero_inventario']),
                ':id_categoria'      => (int)$datos['id_categoria'],
                ':descripcion'       => trim($datos['descripcion']),
                ':marca'             => trim($datos['marca']),
                ':modelo'            => trim($datos['modelo']),
                ':numero_serie'      => !empty($datos['numero_serie']) ? trim($datos['numero_serie']) : null,
                ':condicion_actual'  => $datos['condicion_actual'] ?? 'buena',
                ':disponibilidad'    => $datos['disponibilidad'] ?? 'disponible'
            ]);
            echo json_encode(['ok' => true, 'mensaje' => 'Equipo registrado correctamente']);
        }

    // =========================================================
    // 3. ELIMINACIÓN DE EQUIPO (DELETE)
    // =========================================================
    } elseif ($metodo === 'DELETE') {
        // Obtiene el ID desde el JSON del cuerpo o como parámetro en la URL
        $datos = json_decode(file_get_contents('php://input'), true) ?? [];
        $id_equipo = (int)($datos['id_equipo'] ?? $_GET['id_equipo'] ?? 0);

        // Valida que el ID recibido sea un entero positivo
        if ($id_equipo <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'ID de equipo no válido.']);
            exit;
        }

        // Ejecuta el borrado del registro en MariaDB
        $stmt = $pdo->prepare("DELETE FROM equipos WHERE id_equipo = :id_equipo");
        $stmt->execute([':id_equipo' => $id_equipo]);

        // Si no se afectó ninguna fila, el ID no existía en la tabla
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'mensaje' => 'El equipo no existe o ya fue eliminado.']);
            exit;
        }

        echo json_encode(['ok' => true, 'mensaje' => 'Equipo eliminado correctamente.']);
    }
} catch (PDOException $e) {
    // Devuelve errores de integridad (ej. número de inventario duplicado o FK en préstamos) con HTTP 400
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}