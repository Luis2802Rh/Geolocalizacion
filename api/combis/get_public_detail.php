<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../core/response.php";

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$id = $_GET['id'] ?? null;
if (!$id) {
    Response::error("El parámetro 'id' es requerido", 400);
}

try {
    $database = new Database();
    $conexion = $database->connect();

    // 1. Obtener la combi
    $stmtCombi = $conexion->prepare("
        SELECT id, numero_unidad, descripcion
        FROM combis
        WHERE id = ?
    ");
    $stmtCombi->execute([$id]);
    $combi = $stmtCombi->fetch(PDO::FETCH_ASSOC);

    if (!$combi) {
        Response::error("Combi no encontrada", 404);
    }

    // 2. Obtener la ruta
    $stmtRuta = $conexion->prepare("
        SELECT polyline_ida, distancia_ida, duracion_ida, polyline_regreso, distancia_regreso, duracion_regreso
        FROM rutas
        WHERE combi_id = ?
        LIMIT 1
    ");
    $stmtRuta->execute([$id]);
    $ruta = $stmtRuta->fetch(PDO::FETCH_ASSOC);

    // 3. Obtener los precios
    $stmtPrecios = $conexion->prepare("
        SELECT origen, destino, precio
        FROM combi_precios
        WHERE combi_id = ?
    ");
    $stmtPrecios->execute([$id]);
    $precios = $stmtPrecios->fetchAll(PDO::FETCH_ASSOC);

    // 4. Formatear la respuesta
    $resultado = [
        "id" => (int)$combi["id"],
        "numero_unidad" => $combi["numero_unidad"],
        "descripcion" => $combi["descripcion"],
        "ruta" => [
            "polyline_ida" => $ruta ? $ruta["polyline_ida"] : null,
            "polyline_regreso" => $ruta ? $ruta["polyline_regreso"] : null,
            "distancia_ida" => $ruta ? (int)$ruta["distancia_ida"] : 0,
            "distancia_regreso" => $ruta ? (int)$ruta["distancia_regreso"] : 0,
            "duracion_ida" => $ruta ? (int)$ruta["duracion_ida"] : 0,
            "duracion_regreso" => $ruta ? (int)$ruta["duracion_regreso"] : 0
        ],
        "precios" => array_map(function($p) {
            return [
                "origen" => $p["origen"],
                "destino" => $p["destino"],
                "precio" => (float)$p["precio"]
            ];
        }, $precios)
    ];

    Response::success($resultado, "Detalle de la combi obtenido con éxito");

} catch (PDOException $e) {
    Response::error("Error de base de datos: " . $e->getMessage());
}
