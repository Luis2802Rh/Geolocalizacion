<?php
require_once __DIR__ . "/../core/AuthMiddleware.php";
require_once __DIR__ . "/../core/response.php";
require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: PUT, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Validar que sea un usuario logueado (solo los trazadores y admins pueden editar)
$user = AuthMiddleware::verifyToken();

$database = new Database();
$conexion = $database->connect();

$id = $_GET['id'] ?? null;
if (!$id) {
    Response::error("El parámetro 'id' en la URL es requerido para actualizar", 400);
}

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["numero_unidad"]) || !isset($data["descripcion"])) {
    Response::error("Los campos 'numero_unidad' y 'descripcion' son requeridos");
}

$numero_unidad = trim($data["numero_unidad"]);
$descripcion = trim($data["descripcion"]);

try {
    // Si eres administrador, tal vez puedas editar cualquiera. Si eres trazador, solo la tuya.
    // Asumiremos que solo el creador (`usuario_id`) puede editarla.
    if ($user['rol'] === 'admin') {
        $stmt = $conexion->prepare("UPDATE combis SET numero_unidad = ?, descripcion = ? WHERE id = ?");
        $stmt->execute([$numero_unidad, $descripcion, $id]);
    } else {
        $stmt = $conexion->prepare("UPDATE combis SET numero_unidad = ?, descripcion = ? WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$numero_unidad, $descripcion, $id, $user['id']]);
        
        if ($stmt->rowCount() === 0) {
            Response::error("No tienes permisos para editar esta combi o no existe", 403);
        }
    }

    Response::success(null, "Información de la combi actualizada exitosamente");

} catch (PDOException $e) {
    Response::error("Error al actualizar la combi: " . $e->getMessage());
}
