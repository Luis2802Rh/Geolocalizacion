<?php
require_once __DIR__ . "/../core/AuthMiddleware.php";
require_once __DIR__ . "/../core/response.php";
require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json");

// Validar que sea un usuario logueado
$user = AuthMiddleware::verifyToken();

$database = new Database();
$conexion = $database->connect();

// Obtenemos las micros del usuario y verificamos si tienen ida y regreso
// Se asume la existencia de la tabla 'rutas' y 'ruta_puntos'
$sql = "
    SELECT 
        c.*,
        r.id as ruta_id,
        CASE WHEN r.polyline_ida IS NOT NULL AND r.polyline_ida != '' THEN 1 ELSE 0 END as tiene_ida,
        CASE WHEN r.polyline_regreso IS NOT NULL AND r.polyline_regreso != '' THEN 1 ELSE 0 END as tiene_regreso
    FROM combis c
    LEFT JOIN rutas r ON r.combi_id = c.id
    WHERE c.usuario_id = ?
    ORDER BY c.id DESC
";

try {
    $stmt = $conexion->prepare($sql);
    $stmt->execute([$user["id"]]);
    $combis = $stmt->fetchAll();

    // Formatear estado para el frontend
    foreach ($combis as &$combi) {
        $combi["estado_ruta"] = ($combi["tiene_ida"] == 1 && $combi["tiene_regreso"] == 1) ? "ruta lista" : "sin ruta";
    }

    Response::success($combis);
} catch (PDOException $e) {
    Response::error("Error de base de datos: " . $e->getMessage());
}