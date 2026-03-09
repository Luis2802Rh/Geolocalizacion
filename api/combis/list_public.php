<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../core/response.php";

header("Content-Type: application/json");

// Permitir CORS para la app móvil
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $database = new Database();
    $conexion = $database->connect();

    // 1. Obtener todas las combis
    $stmtCombis = $conexion->prepare("
        SELECT id, numero_unidad, descripcion
        FROM combis
        ORDER BY numero_unidad ASC
    ");
    $stmtCombis->execute();
    $combis = $stmtCombis->fetchAll(PDO::FETCH_ASSOC);

    Response::success($combis, "Catálogo de combis obtenido con éxito");

} catch (PDOException $e) {
    Response::error("Error al obtener el catálogo: " . $e->getMessage());
}
