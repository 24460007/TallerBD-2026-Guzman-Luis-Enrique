<?php
// Activa el tipado estricto y carga la conexión PDO ($pdo) con cabecera JSON
declare(strict_types=1);
require_once 'conexion.php';

// Detecta el verbo HTTP enviado desde js/app.js (GET o POST)
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    // =========================================================
    // 1. CONSULTA DE SOLICITANTES (GET)
    // =========================================================
    if ($metodo === 'GET') {
        // Verifica si se pidió el filtro ?activos=1 (usado en los selectores de prestamos.html)
        $soloActivos = isset($_GET['activos']) && $_GET['activos'] === '1';

        // Obtiene el listado ordenado alfabéticamente por nombre
        $sql = "SELECT * FROM solicitantes"
             . ($soloActivos ? " WHERE estado = 'activo'" : "")
             . " ORDER BY nombre ASC";

        $stmt = $pdo->query($sql);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);

    // =========================================================
    // 2. CREACIÓN Y CAMBIO DE ESTADO (POST)
    // =========================================================
    } elseif ($metodo === 'POST') {
        // Decodifica el cuerpo JSON enviado por fetch() (o $_POST como respaldo)
        $datos = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $accion = $datos['accion'] ?? 'crear';

        if ($accion === 'cambiar_estado') {
            // Alterna el ENUM 'estado' directamente en MariaDB ('activo' <-> 'inactivo')
            $stmt = $pdo->prepare("UPDATE solicitantes
                                   SET estado = IF(estado = 'activo', 'inactivo', 'activo')
                                   WHERE id_solicitante = :id");
            $stmt->execute([':id' => (int)$datos['id_solicitante']]);
            echo json_encode(['ok' => true, 'mensaje' => 'Estado del solicitante actualizado']);
        } else {
            // Inserta un nuevo solicitante; si teléfono viene vacío, guarda NULL en MariaDB
            $stmt = $pdo->prepare("INSERT INTO solicitantes (numero_institucional, nombre, departamento, telefono, estado)
                                   VALUES (:numero_institucional, :nombre, :departamento, :telefono, :estado)");
            $stmt->execute([
                ':numero_institucional' => trim($datos['numero_institucional']),
                ':nombre'               => trim($datos['nombre']),
                ':departamento'         => trim($datos['departamento']),
                ':telefono'             => !empty($datos['telefono']) ? trim($datos['telefono']) : null,
                ':estado'               => $datos['estado'] ?? 'activo'
            ]);
            echo json_encode(['ok' => true, 'mensaje' => 'Solicitante registrado correctamente']);
        }
    }
} catch (PDOException $e) {
    // Captura errores de restricción (ej. numero_institucional duplicado) y responde con HTTP 400
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}