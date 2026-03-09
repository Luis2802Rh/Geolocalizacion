<?php
require_once __DIR__ . "/../core/AuthMiddleware.php";
require_once __DIR__ . "/../core/response.php";
require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json");

// Validar token
$user = AuthMiddleware::verifyToken();

$database = new Database();
$conexion = $database->connect();

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["combi_id"])) {
    Response::error("Datos incompletos: se requiere combi_id");
}

$combi_id = (int)$data["combi_id"];
$creada_por = $user["id"];

// Verificar que la combi existe y pertenece al usuario (o es admin)
if ($user['rol'] === 'admin') {
    $check = $conexion->prepare("SELECT id, numero_unidad FROM combis WHERE id = ?");
    $check->execute([$combi_id]);
} else {
    $check = $conexion->prepare("SELECT id, numero_unidad FROM combis WHERE id = ? AND usuario_id = ?");
    $check->execute([$combi_id, $user['id']]);
}

$combi = $check->fetch();
if (!$combi) {
    Response::error("Combi no encontrada o no tienes permisos sobre ella", 404);
}

// Verificar si ya existe una ruta para esa combi
$checkRuta = $conexion->prepare("SELECT id FROM rutas WHERE combi_id = ?");
$checkRuta->execute([$combi_id]);
$rutaExistente = $checkRuta->fetch();

if ($rutaExistente) {
    // Si ya existe, devolvemos el id existente (para poder editar)
    Response::success([
        "ruta_id" => (int)$rutaExistente["id"],
        "existente" => true
    ], "La ruta ya existía, se usará la existente para editar");
}

// Crear nombre a partir de la unidad
$nombre = isset($data["nombre"]) ? $data["nombre"] : "Ruta de " . $combi["numero_unidad"];

$stmt = $conexion->prepare("INSERT INTO rutas (combi_id, nombre, creada_por) VALUES (?, ?, ?)");

if ($stmt->execute([$combi_id, $nombre, $creada_por])) {
    Response::success([
        "ruta_id" => (int)$conexion->lastInsertId(),
        "existente" => false
    ], "Ruta creada correctamente");
} else {
    Response::error("Error al crear ruta");
}