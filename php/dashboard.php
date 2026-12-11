<?php
// Activa el tipado estricto y carga la conexión PDO ($pdo) con cabecera JSON
declare(strict_types=1);
require_once 'conexion.php';

try {
    // Ejecuta las 4 consultas agregadas (COUNT) para alimentar las tarjetas KPI de index.html
    $resumen = [
        // Total general de equipos registrados en el inventario
        'total_equipos'     => (int)$pdo->query("SELECT COUNT(*) FROM equipos")->fetchColumn(),
        // Equipos listos para prestarse en este momento
        'disponibles'       => (int)$pdo->query("SELECT COUNT(*) FROM equipos WHERE disponibilidad = 'disponible'")->fetchColumn(),
        // Préstamos actualmente abiertos (pendientes de devolución)
        'prestamos_activos' => (int)$pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado = 'activo'")->fetchColumn(),
        // Equipos fuera de servicio por reparación o revisión técnica
        'en_mantenimiento'  => (int)$pdo->query("SELECT COUNT(*) FROM equipos WHERE disponibilidad = 'mantenimiento'")->fetchColumn(),
    ];

    // Devuelve el objeto resumen en JSON para que js/app.js actualice los contadores
    echo json_encode(['ok' => true, 'data' => $resumen]);
} catch (PDOException $e) {
    // Si ocurre algún error SQL al consultar las tablas, responde con código HTTP 500
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}


// Devuelve el conteo total de equipos, disponibles, prestamos activos y en mantenimiento  -->