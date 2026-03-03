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

if (!isset($data["ruta_id"]) || !isset($data["tipo"]) || !isset($data["puntos"])) {
    Response::error("Datos incompletos");
}

$ruta_id = $data["ruta_id"];
$tipo = $data["tipo"]; // ida o regreso
$puntos = $data["puntos"];

// Validar tipo
if (!in_array($tipo, ["ida", "regreso"])) {
    Response::error("Tipo de ruta inválido");
}

try {
    $conexion->beginTransaction();

    // 1. Eliminar puntos previos de este tipo para esta ruta
    $del = $conexion->prepare("DELETE FROM ruta_puntos WHERE ruta_id = ? AND tipo = ?");
    $del->execute([$ruta_id, $tipo]);

    // 2. Insertar nuevos puntos
    $stmt = $conexion->prepare("
        INSERT INTO ruta_puntos (ruta_id, tipo, latitud, longitud, orden)
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($puntos as $index => $punto) {
        $stmt->execute([
            $ruta_id,
            $tipo,
            $punto["lat"],
            $punto["lng"],
            $punto["orden"] ?? ($index + 1)
        ]);
    }

    $conexion->commit();
    Response::success(null, "Puntos guardados correctamente");

} catch (PDOException $e) {
    $conexion->rollBack();
    Response::error("Error al guardar puntos: " . $e->getMessage());
}