<?php
declare(strict_types=1);

require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/core/response.php";
require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/core/AuthMiddleware.php";
require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    Response::error("Método no permitido", 405);
}

// 🔐 Verificar token
$user = AuthMiddleware::verifyToken();

// 🔐 Solo admin puede listar
AuthMiddleware::requireRole("admin", $user);

$database = new Database();
$db = $database->connect();

// Obtener usuarios pendientes
$stmt = $db->prepare("
    SELECT id, nombre, correo, rol, created_at
    FROM usuarios
    WHERE estado = 'pendiente'
    ORDER BY created_at DESC
");
$stmt->execute();

$usuarios = $stmt->fetchAll();

Response::success($usuarios, "Usuarios pendientes obtenidos");