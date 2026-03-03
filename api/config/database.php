<?php
declare(strict_types=1);

class Database {

    private string $host = "localhost";
    private string $port = "3307"; // ← TU PUERTO MYSQL
    private string $db_name = "geo_rutas_db";
    private string $username = "root";
    private string $password = "";
    private string $charset = "utf8mb4";

    public function connect(): PDO {

        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset={$this->charset}";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        return new PDO($dsn, $this->username, $this->password, $options);
    }
}