<?php
header("Content-Type: application/json");
require_once(__DIR__ . "/../config/database.php");

if (!isset($_GET["combi_id"])) {
    echo json_encode([
        "status" => "error",
        "message" => "Falta combi_id"
    ]);
    exit;
}

try {

    $database = new Database();
    $conexion = $database->connect();

    $sql = "SELECT id, origen, destino, precio
            FROM combi_precios
            WHERE combi_id = :combi_id
            ORDER BY id DESC";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        ":combi_id" => intval($_GET["combi_id"])
    ]);

    $precios = $stmt->fetchAll();

    echo json_encode([
        "status" => "success",
        "precios" => $precios
    ]);

} catch (PDOException $e) {

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}