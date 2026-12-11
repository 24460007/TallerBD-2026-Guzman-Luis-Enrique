<?php
// Activa el tipado estricto y carga la conexión PDO ($pdo) con cabecera JSON
declare(strict_types=1);
require_once 'conexion.php';

// Detecta el verbo HTTP enviado desde js/app.js (GET o POST)
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    // =========================================================
    // 1. CONSULTA DE ENCARGADOS (GET)
    // =========================================================
    if ($metodo === 'GET') {
        // Verifica si se pidió el filtro ?activos=1 (usado en los selectores de prestamos.html)
        $soloActivos = isset($_GET['activos']) && $_GET['activos'] === '1';

        // Selecciona los datos públicos del encargado; omite 'contrasena' por seguridad
        $sql = "SELECT id_encargado, numero_empleado, nombre, usuario, estado FROM encargados"
             . ($soloActivos ? " WHERE estado = 'activo'" : "")
             . " ORDER BY nombre ASC";

        $stmt = $pdo->query($sql);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);

    // =========================================================
    // 2. CREACIÓN Y CAMBIO DE ESTADO (POST)
    // =========================================================
    } elseif ($metodo === 'POST') {
        // Decodifica el cuerpo JSON enviado por fetch()
        $datos = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $accion = $datos['accion'] ?? 'crear';

        if ($accion === 'cambiar_estado') {
            // Alterna el ENUM 'estado' directamente en MariaDB ('activo' <-> 'inactivo')
            $stmt = $pdo->prepare("UPDATE encargados
                                   SET estado = IF(estado = 'activo', 'inactivo', 'activo')
                                   WHERE id_encargado = :id_encargado");
            $stmt->execute([':id_encargado' => (int)$datos['id_encargado']]);
            echo json_encode(['ok' => true, 'mensaje' => 'Estado del encargado actualizado']);
        } else {
            // Inserta un nuevo encargado encriptando su contraseña con bcrypt/Argon2 (PASSWORD_DEFAULT)
            $stmt = $pdo->prepare("INSERT INTO encargados (numero_empleado, nombre, usuario, contrasena, estado)
                                   VALUES (:numero_empleado, :nombre, :usuario, :contrasena, :estado)");
            $stmt->execute([
                ':numero_empleado' => trim($datos['numero_empleado']),
                ':nombre'          => trim($datos['nombre']),
                ':usuario'         => trim($datos['usuario']),
                ':contrasena'      => password_hash($datos['contrasena'], PASSWORD_DEFAULT),
                ':estado'          => $datos['estado'] ?? 'activo'
            ]);
            echo json_encode(['ok' => true, 'mensaje' => 'Encargado registrado correctamente']);
        }
    }
} catch (PDOException $e) {
    // Captura errores de restricción (ej. numero_empleado o usuario duplicado) y responde con HTTP 400
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}