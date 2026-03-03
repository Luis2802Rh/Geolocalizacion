<?php
require_once __DIR__ . "/../core/AuthMiddleware.php";
require_once __DIR__ . "/../core/response.php";
require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json; charset=UTF-8");

// Validar que sea un trazador logueado
$user = AuthMiddleware::verifyToken();
AuthMiddleware::requireRole("trazador", $user);

$database = new Database();
$conexion = $database->connect();

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["numero_unidad"]) || trim($data["numero_unidad"]) === "") {
    Response::error("El nombre de la línea/micro es requerido");
}

$numero = trim($data["numero_unidad"]);
$descripcion = isset($data["descripcion"]) ? trim((string)$data["descripcion"]) : null;
$usuario_id = $user["id"];

// Nota: Hemos eliminado el campo 'placa' según los nuevos requerimientos.
// Se asume que la tabla 'combis' tiene una columna 'usuario_id'.
try {
    $stmt = $conexion->prepare("INSERT INTO combis (numero_unidad, descripcion, usuario_id) VALUES (?, ?, ?)");
    
    if ($stmt->execute([$numero, $descripcion, $usuario_id])) {
        $combiId = (int)$conexion->lastInsertId();
        
        Response::success([
            "combi_id" => $combiId
        ], "Combi creada correctamente");
    } else {
        Response::error("Error al crear combi");
    }
} catch (PDOException $e) {
    // Si falla por falta de columna, intentamos sin usuario_id para no bloquear totalmente, 
    // pero lo ideal es que la tabla esté actualizada.
    Response::error("Error de base de datos: " . $e->getMessage());
}