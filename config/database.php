<?php
$host = 'localhost';
$db   = 'gestion_comercial_pasca';
$user = 'root';
$pass = ''; // En XAMPP normalmente está vacío. Ajusta si configuraste contraseña.
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit('No fue posible conectar con MySQL. Verifica XAMPP y database.php. Detalle: ' . htmlspecialchars($e->getMessage()));
}
