<?php
declare(strict_types=1);

require_once __DIR__ . "/../../config/config.php";
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../core/response.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    Response::error("Método no permitido", 405);
}

$data = json_decode(file_get_contents("php://input"), true);

if (
    empty($data["nombre"]) ||
    empty($data["correo"]) ||
    empty($data["password"])
) {
    Response::error("Datos incompletos");
}

try {
    $database = new Database();
    $db = $database->connect();

    $stmt = $db->prepare("SELECT id FROM usuarios WHERE correo = ?");
    $stmt->execute([$data["correo"]]);

    if ($stmt->fetch()) {
        Response::error("El correo ya está registrado");
    }

    $passwordHash = password_hash($data["password"], PASSWORD_BCRYPT);

    $stmt = $db->prepare("
        INSERT INTO usuarios (nombre, correo, password_hash, rol, estado)
        VALUES (?, ?, ?, 'trazador', 'pendiente')
    ");

    $stmt->execute([
        $data["nombre"],
        $data["correo"],
        $passwordHash
    ]);

    Response::success(null, "Usuario registrado. Pendiente de aprobación.");

} catch (Exception $e) {
    Response::error("Error interno del servidor", 500);
}