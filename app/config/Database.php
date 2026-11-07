<?php
// app/config/Database.php — PDO singleton connection

class Database {
    private static ?PDO $conn = null;

    private function __construct() {}

    public static function connect(): PDO {
        if (self::$conn === null) {
            $host   = 'localhost';
            $port   = 4306;
            $dbname = 'syncora';
            $user   = 'root';
            $pass   = '';

            self::$conn = new PDO(
                "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        }

        return self::$conn;
    }
}

