<?php
// ============================================================
// ΠΑΡΟΥΣΙΑΣΗ — Σύνδεση με τη βάση δεδομένων
//
// Χρησιμοποιούμε PDO (PHP Data Objects) — ένα abstraction layer
// που μας επιτρέπει να γράφουμε SQL ανεξάρτητα από τον τύπο της βάσης.
//
// Singleton pattern: η σύνδεση δημιουργείται ΜΟΝΟ μία φορά.
// Αν κληθεί get_db() 5 φορές σε ένα request, επιστρέφει πάντα
// το ίδιο PDO object — δεν ανοίγει 5 συνδέσεις.
// ============================================================
function get_db(): PDO {
    // static: η μεταβλητή "θυμάται" την τιμή της μεταξύ κλήσεων
    static $pdo = null;

    if ($pdo === null) {
        // Τα credentials διαβάζονται από environment variables
        // που ορίζονται στο docker-compose.yml — δεν είναι hardcoded στον κώδικα
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_NAME') ?: 'alumni_db'
        );
        $pdo = new PDO($dsn,
            getenv('DB_USER') ?: 'alumni_user',
            getenv('DB_PASS') ?: 'alumni_pass',
            // ERRMODE_EXCEPTION: αν κάτι πάει λάθος στη βάση,
            // η PDO ρίχνει exception αντί να επιστρέφει false
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
    return $pdo;
}
