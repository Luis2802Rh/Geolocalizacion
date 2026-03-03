<?php
declare(strict_types=1);

require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/core/response.php";
require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/core/AuthMiddleware.php";
require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    Response::error("Método no permitido", 405);
}

// 🔐 Verificar token
$user = AuthMiddleware::verifyToken();

$database = new Database();
$db = $database->connect();

// ❌ Invalidar token (ponerlo en NULL)
$stmt = $db->prepare("UPDATE usuarios SET token = NULL WHERE id = ?");
$stmt->execute([$user["id"]]);

Response::success(null, "Sesión cerrada correctamente");