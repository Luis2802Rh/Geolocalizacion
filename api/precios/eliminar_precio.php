<?php
header("Content-Type: application/json");
require_once(__DIR__ . "/../config/database.php");

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["id"])) {
    echo json_encode([
        "status" => "error",
        "message" => "ID requerido"
    ]);
    exit;
}

try {

    $database = new Database();
    $conexion = $database->connect();

    $sql = "DELETE FROM combi_precios WHERE id = :id";
    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        ":id" => intval($data["id"])
    ]);

    echo json_encode([
        "status" => "success",
        "message" => "Precio eliminado"
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}