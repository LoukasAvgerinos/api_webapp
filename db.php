<?php
// Διαβάζουμε από environment variables (ορίζονται στο docker-compose.yml)
// Έτσι δεν hardcode-άρουμε credentials στον κώδικα
function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_NAME') ?: 'alumni_db'
        );
        $pdo = new PDO($dsn,
            getenv('DB_USER') ?: 'alumni_user',
            getenv('DB_PASS') ?: 'alumni_pass',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
    return $pdo;
}
