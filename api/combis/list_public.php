<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../core/response.php";

header("Content-Type: application/json");

// Permitir CORS para la app móvil
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $database = new Database();
    $conexion = $database->connect();

    // Obtener TODAS las combis registradas (independiente de si tienen ruta o no)
    $stmtCombis = $conexion->prepare("
        SELECT id, numero_unidad, descripcion, created_at
        FROM combis
        ORDER BY numero_unidad ASC
    ");
    $stmtCombis->execute();
    $combis = $stmtCombis->fetchAll(PDO::FETCH_ASSOC);

    // Formatear la respuesta con tipado correcto
    $resultado = array_map(function ($c) {
        return [
            "id"            => (int)$c["id"],
            "numero_unidad" => $c["numero_unidad"],
            "descripcion"   => $c["descripcion"] ?? ""
        ];
    }, $combis);

    Response::success($resultado, "Catálogo de combis obtenido con éxito");

} catch (PDOException $e) {
    Response::error("Error al obtener el catálogo: " . $e->getMessage());
}
