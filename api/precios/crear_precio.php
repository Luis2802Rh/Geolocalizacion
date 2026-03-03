<?php
header("Content-Type: application/json");
require_once(__DIR__ . "/../config/database.php");

$data = json_decode(file_get_contents("php://input"), true);

if (
    !isset($data["combi_id"]) ||
    !isset($data["origen"]) ||
    !isset($data["destino"]) ||
    !isset($data["precio"])
) {
    echo json_encode([
        "status" => "error",
        "message" => "Datos incompletos"
    ]);
    exit;
}

try {

    // 🔥 Crear conexión PDO
    $database = new Database();
    $conexion = $database->connect();

    $sql = "INSERT INTO combi_precios (combi_id, origen, destino, precio)
            VALUES (:combi_id, :origen, :destino, :precio)";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        ":combi_id" => intval($data["combi_id"]),
        ":origen"   => trim($data["origen"]),
        ":destino"  => trim($data["destino"]),
        ":precio"   => floatval($data["precio"])
    ]);

    echo json_encode([
        "status" => "success",
        "message" => "Precio registrado"
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}