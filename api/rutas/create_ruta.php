<?php
require_once __DIR__ . "/../config/database.php";
header("Content-Type: application/json");

$database = new Database();
$conexion = $database->connect();

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["combi_id"]) || !isset($data["nombre"])) {
    echo json_encode([
        "status" => "error",
        "message" => "Datos incompletos"
    ]);
    exit;
}

$combi_id = $data["combi_id"];
$nombre = $data["nombre"];
$creada_por = $data["creada_por"] ?? 1; // temporal mientras haces login real

// Verificar si ya existe una ruta para esa combi
$check = $conexion->prepare("SELECT id FROM rutas WHERE combi_id = ?");
$check->execute([$combi_id]);

if ($check->rowCount() > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Esta combi ya tiene una ruta asignada"
    ]);
    exit;
}

$stmt = $conexion->prepare("INSERT INTO rutas (combi_id, nombre, creada_por) VALUES (?, ?, ?)");

if ($stmt->execute([$combi_id, $nombre, $creada_por])) {
    echo json_encode([
        "status" => "success",
        "message" => "Ruta creada correctamente",
        "ruta_id" => $conexion->lastInsertId()
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Error al crear ruta"
    ]);
}