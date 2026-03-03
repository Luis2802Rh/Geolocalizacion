<?php
declare(strict_types=1);

require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/database.php";

class AuthMiddleware
{
    public static function verifyToken(): array
    {
        $headers = getallheaders();

        if (!isset($headers["Authorization"])) {
            Response::error("Token no proporcionado", 401);
        }

        $token = str_replace("Bearer ", "", $headers["Authorization"]);

        $database = new Database();
        $db = $database->connect();

        $stmt = $db->prepare("SELECT id, nombre, rol FROM usuarios WHERE token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error("Token inválido o expirado", 401);
        }

        return $user;
    }

    public static function requireRole(string $role, array $user): void
    {
        if ($user["rol"] !== $role) {
            Response::error("Acceso no autorizado", 403);
        }
    }
}