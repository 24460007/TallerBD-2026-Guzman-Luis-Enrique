<?php
// Activa el tipado estricto y carga la conexión PDO ($pdo) con cabecera JSON
declare(strict_types=1);
require_once 'conexion.php';

// Detecta el verbo HTTP enviado desde js/app.js (GET o POST)
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    // =========================================================
    // 1. CONSULTA DE CATEGORÍAS (GET)
    // =========================================================
    if ($metodo === 'GET') {
        // Obtiene todas las categorías ordenadas alfabéticamente para llenar el select de equipos.html
        $stmt = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC");
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);

    // =========================================================
    // 2. REGISTRO DE NUEVA CATEGORÍA (POST)
    // =========================================================
    } elseif ($metodo === 'POST') {
        // Decodifica el cuerpo JSON enviado por fetch() (o $_POST como respaldo)
        $datos = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        // Inserta la categoría; si la descripción viene vacía, guarda NULL en MariaDB
        $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (:nombre, :descripcion)");
        $stmt->execute([
            ':nombre'      => trim($datos['nombre'] ?? ''),
            ':descripcion' => !empty($datos['descripcion']) ? trim($datos['descripcion']) : null
        ]);
        echo json_encode(['ok' => true, 'mensaje' => 'Categoría registrada correctamente']);
    }
} catch (PDOException $e) {
    // Captura errores de integridad (ej. nombre de categoría duplicado) y responde con HTTP 400
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}