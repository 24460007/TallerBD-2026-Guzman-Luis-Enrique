<?php
// Activa el tipado estricto en PHP para evitar conversiones automáticas inesperadas
declare(strict_types=1);

// Indica al navegador que todas las respuestas de la API serán en formato JSON con codificación UTF-8
header('Content-Type: application/json; charset=utf-8');

// Parámetros de conexión al servidor MariaDB (VM Debian 13 / Producción)
// Nota: Reemplazar 'Cambiar_Password_Admin_2026!' por la contraseña asignada al ejecutar sql/admin_usuarios.sql
$host    = 'localhost';
$db      = 'sistemacontrol';
$user    = 'encargado_admin';
$pass    = 'Cambiar_Password_Admin_2026!';
$charset = 'utf8mb4';

// Cadena de conexión DSN (Data Source Name) especificando host, puerto 3306, base de datos y juego de caracteres
$dsn = "mysql:host=$host;port=3306;dbname=$db;charset=$charset";

// Opciones de seguridad y comportamiento para PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones capturables ante errores SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve los resultados como arreglos asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa sentencias preparadas reales en MariaDB (protege contra inyección SQL)
];

try {
    // Crea la instancia global $pdo que reutilizarán todos los endpoints de la carpeta php/
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Si falla la conexión, responde con código HTTP 500 y un JSON legible para que el frontend muestre la alerta
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'mensaje' => 'Error de conexión con MariaDB: ' . $e->getMessage()
    ]);
    exit;
}