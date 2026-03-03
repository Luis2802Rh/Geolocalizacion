<?php
declare(strict_types=1);

class Response {

    public static function success($data = null, string $message = "OK"): void {
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "message" => $message,
            "data" => $data
        ]);
        exit;
    }

    public static function error(string $message = "Error", int $code = 400): void {
        http_response_code($code);
        echo json_encode([
            "status" => "error",
            "message" => $message
        ]);
        exit;
    }
}