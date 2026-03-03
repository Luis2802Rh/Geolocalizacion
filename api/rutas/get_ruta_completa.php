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

    // Obtener puntos
    $stmtPuntos = $conexion->prepare("
        SELECT tipo, latitud as lat, longitud as lng, orden
        FROM ruta_puntos
        WHERE ruta_id = ?
        ORDER BY tipo, orden ASC
    ");
    $stmtPuntos->execute([$ruta["id"]]);
    $puntos = $stmtPuntos->fetchAll();

    // Separar ida y regreso
    $ida = [];
    $regreso = [];

    foreach ($puntos as $p) {
        $punto = [
            "lat" => (float)$p["lat"],
            "lng" => (float)$p["lng"],
            "orden" => (int)$p["orden"]
        ];
        if ($p["tipo"] === "ida") {
            $ida[] = $punto;
        } else {
            $regreso[] = $punto;
        }
    }

    Response::success([
        "id" => $ruta["id"],
        "nombre" => $ruta["nombre"],
        "ida" => $ida,
        "regreso" => $regreso
    ], "Ruta obtenida con éxito");

} catch (PDOException $e) {
    Response::error("Error de base de datos: " . $e->getMessage());
}