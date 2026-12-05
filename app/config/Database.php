<?php
// app/config/Database.php — PDO singleton connection

class Database {
    private static ?PDO $conn = null;

    private function __construct() {}

    public static function connect(): PDO {
        if (self::$conn === null) {
            $host   = getenv('DB_HOST') ?: 'localhost';
            $port   = (int)(getenv('DB_PORT') ?: 4306);
            $dbname = getenv('DB_NAME') ?: 'syncora';
            $user   = getenv('DB_USER') ?: 'root';
            $pass   = getenv('DB_PASS') ?: '';

            try {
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
                // Match PHP's timezone (set in env.php). An offset, because XAMPP's MySQL has no named-zone tables.
                self::$conn->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $e) {
                http_response_code(500);
                die('<div style="font-family:Inter,-apple-system,sans-serif;max-width:540px;margin:5rem auto;padding:2rem;background:#FFFFFF;border-radius:14px;border:1px solid #E8ECF2;box-shadow:0 8px 24px rgba(38,52,69,0.08);color:#263445;">
                        <h2 style="color:#D9534F;margin-bottom:0.75rem;font-size:1.3rem;">Database Connection Error</h2>
                        <p style="color:#687586;line-height:1.6;font-size:0.92rem;">
                            Syncora could not connect to MySQL at <code style="background:#F1F5F9;padding:2px 6px;border-radius:4px;color:#1E293B;">' . htmlspecialchars($host . ':' . $port) . '</code>.
                        </p>
                        <div style="background:#F8FAFC;border-left:4px solid #7FABD6;padding:1rem;margin-top:1rem;border-radius:6px;font-size:0.88rem;color:#334155;">
                            <strong>How to fix:</strong>
                            <ol style="margin:0.5rem 0 0 1.2rem;line-height:1.6;">
                                <li>Open <strong>XAMPP Control Panel</strong>.</li>
                                <li>Click <strong>Start</strong> next to <strong>MySQL</strong>.</li>
                                <li>Verify that MySQL is configured to port <strong>' . $port . '</strong>.</li>
                            </ol>
                        </div>
                     </div>');
            }
        }

        return self::$conn;
    }
}
