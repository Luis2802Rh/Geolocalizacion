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
    Response::error("Datos incompletos: se requieren ruta_id, tipo y polyline");
}

$ruta_id  = (int)$data["ruta_id"];
$tipo     = $data["tipo"]; // ida o regreso
$polyline = $data["polyline"];
$distancia = isset($data["distancia_metros"])  ? (int)$data["distancia_metros"]  : 0;
$duracion  = isset($data["duracion_segundos"]) ? (int)$data["duracion_segundos"] : 0;

// Validar tipo
if (!in_array($tipo, ["ida", "regreso"])) {
    Response::error("Tipo de ruta inválido. Debe ser 'ida' o 'regreso'");
}

// Verificar que la ruta existe y pertenece a una combi del usuario
if ($user['rol'] === 'admin') {
    $checkRuta = $conexion->prepare("SELECT r.id FROM rutas r WHERE r.id = ?");
    $checkRuta->execute([$ruta_id]);
} else {
    $checkRuta = $conexion->prepare("
        SELECT r.id FROM rutas r
        INNER JOIN combis c ON c.id = r.combi_id
        WHERE r.id = ? AND c.usuario_id = ?
    ");
    $checkRuta->execute([$ruta_id, $user['id']]);
}

$rutaValida = $checkRuta->fetch();
if (!$rutaValida) {
    Response::error("Ruta no encontrada o no tienes permisos sobre ella", 403);
}

try {
    // Actualizar la tabla de rutas según el tipo
    if ($tipo === "ida") {
        $stmt = $conexion->prepare("
            UPDATE rutas
            SET polyline_ida = ?, distancia_ida = ?, duracion_ida = ?
            WHERE id = ?
        ");
    } else {
        $stmt = $conexion->prepare("
            UPDATE rutas
            SET polyline_regreso = ?, distancia_regreso = ?, duracion_regreso = ?
            WHERE id = ?
        ");
    }

    $stmt->execute([$polyline, $distancia, $duracion, $ruta_id]);

    Response::success(null, "Datos de ruta ($tipo) guardados correctamente");

} catch (PDOException $e) {
    Response::error("Error al guardar puntos: " . $e->getMessage());
}