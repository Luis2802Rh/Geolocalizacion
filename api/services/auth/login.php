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
    !isset($data["correo"]) || 
    !isset($data["password"]) ||
    trim($data["correo"]) === "" ||
    trim($data["password"]) === ""
) {
    Response::error("Datos incompletos", 400);
}

try {
    $database = new Database();
    $db = $database->connect();

    $stmt = $db->prepare("SELECT id, nombre, correo, password_hash, rol, estado FROM usuarios WHERE correo = ?");
    $stmt->execute([$data["correo"]]);
    $user = $stmt->fetch();

    // Validar usuario y contraseña
    if (!$user || !password_verify($data["password"], $user["password_hash"])) {
        Response::error("Credenciales incorrectas", 401);
    }

    // Verificar estado
    if ($user["estado"] !== "aprobado") {
        Response::error("Usuario pendiente de aprobación", 403);
    }

    // Generar token seguro
    $token = bin2hex(random_bytes(32));

    $update = $db->prepare("UPDATE usuarios SET token = ? WHERE id = ?");
    $update->execute([$token, $user["id"]]);

    Response::success([
        "token" => $token,
        "rol" => $user["rol"],
        "nombre" => $user["nombre"]
    ], "Login exitoso");

} catch (Throwable $e) {
    Response::error("Error interno del servidor", 500);
}