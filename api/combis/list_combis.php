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
        (SELECT r.id FROM rutas r WHERE r.combi_id = c.id LIMIT 1) as ruta_id,
        (SELECT COUNT(*) FROM ruta_puntos rp JOIN rutas r2 ON rp.ruta_id = r2.id WHERE r2.combi_id = c.id AND rp.tipo = 'ida') as puntos_ida,
        (SELECT COUNT(*) FROM ruta_puntos rp JOIN rutas r2 ON rp.ruta_id = r2.id WHERE r2.combi_id = c.id AND rp.tipo = 'regreso') as puntos_regreso
    FROM combis c
    WHERE c.usuario_id = ?
    ORDER BY c.id DESC
";

try {
    $stmt = $conexion->prepare($sql);
    $stmt->execute([$user["id"]]);
    $combis = $stmt->fetchAll();

    // Formatear estado para el frontend
    foreach ($combis as &$combi) {
        $combi["estado_ruta"] = ($combi["puntos_ida"] > 0 && $combi["puntos_regreso"] > 0) ? "ruta lista" : "sin ruta";
    }

    Response::success($combis);
} catch (PDOException $e) {
    Response::error("Error de base de datos: " . $e->getMessage());
}