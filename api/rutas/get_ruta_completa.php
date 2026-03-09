<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../core/response.php";

header("Content-Type: application/json");

$database = new Database();
$conexion = $database->connect();

if (!isset($_GET["combi_id"])) {
    Response::error("combi_id requerido");
}

$combi_id = $_GET["combi_id"];

try {
    // Obtener ruta
    $stmtRuta = $conexion->prepare("SELECT * FROM rutas WHERE combi_id = ?");
    $stmtRuta->execute([$combi_id]);
    $ruta = $stmtRuta->fetch();

    if (!$ruta) {
        Response::error("No existe ruta para esta combi", 404);
    }

    // Ya no usamos ruta_puntos, enviamos los datos guardados en la tabla rutas
    Response::success([
        "id" => $ruta["id"],
        "nombre" => $ruta["nombre"],
        "ida" => [
            "tipo" => "ida",
            "polyline" => $ruta["polyline_ida"],
            "distancia_metros" => $ruta["distancia_ida"],
            "duracion_segundos" => $ruta["duracion_ida"]
        ],
        "regreso" => [
            "tipo" => "regreso",
            "polyline" => $ruta["polyline_regreso"],
            "distancia_metros" => $ruta["distancia_regreso"],
            "duracion_segundos" => $ruta["duracion_regreso"]
        ]
    ], "Ruta obtenida con éxito");

} catch (PDOException $e) {
    Response::error("Error de base de datos: " . $e->getMessage());
}