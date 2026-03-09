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

if (!isset($data["ruta_id"]) || !isset($data["tipo"]) || !isset($data["polyline"])) {
    Response::error("Datos incompletos");
}

$ruta_id = $data["ruta_id"];
$tipo = $data["tipo"]; // ida o regreso
$polyline = $data["polyline"];
$distancia = $data["distancia_metros"] ?? 0;
$duracion = $data["duracion_segundos"] ?? 0;

// Validar tipo
if (!in_array($tipo, ["ida", "regreso"])) {
    Response::error("Tipo de ruta inválido");
}

try {
    // 1. Actualizar la tabla de rutas
    if ($tipo === "ida") {
        $stmt = $conexion->prepare("UPDATE rutas SET polyline_ida = ?, distancia_ida = ?, duracion_ida = ? WHERE id = ?");
    } else {
        $stmt = $conexion->prepare("UPDATE rutas SET polyline_regreso = ?, distancia_regreso = ?, duracion_regreso = ? WHERE id = ?");
    }
    
    $stmt->execute([$polyline, $distancia, $duracion, $ruta_id]);

    Response::success(null, "Datos de ruta guardados correctamente");

} catch (PDOException $e) {
    Response::error("Error al guardar puntos: " . $e->getMessage());
}