<?php
declare(strict_types=1);

require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/core/response.php";
require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/core/AuthMiddleware.php";
require_once $_SERVER['DOCUMENT_ROOT'] . "/geo_rutas/api/config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "PUT") {
    Response::error("Método no permitido", 405);
}

// 🔐 Verificar token
$user = AuthMiddleware::verifyToken();

// 🔐 Solo admin puede aprobar
AuthMiddleware::requireRole("admin", $user);

// 📥 Leer JSON
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["usuario_id"])) {
    Response::error("ID de usuario requerido", 400);
}

$database = new Database();
$db = $database->connect();

// Verificar que exista y esté pendiente
$stmt = $db->prepare("SELECT estado FROM usuarios WHERE id = ?");
$stmt->execute([$data["usuario_id"]]);
$usuario = $stmt->fetch();

if (!$usuario) {
    Response::error("Usuario no encontrado", 404);
}

if ($usuario["estado"] === "aprobado") {
    Response::error("El usuario ya está aprobado", 400);
}

// Aprobar usuario
$update = $db->prepare("UPDATE usuarios SET estado = 'aprobado' WHERE id = ?");
$update->execute([$data["usuario_id"]]);

Response::success("Usuario aprobado correctamente");