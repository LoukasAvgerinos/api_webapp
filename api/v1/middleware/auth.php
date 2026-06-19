<?php
require_once __DIR__ . '/jwt.php';

// ============================================================
// ΠΑΡΟΥΣΙΑΣΗ — Guard / Middleware
//
// Αυτή η συνάρτηση καλείται στην ΑΡΧΗ κάθε protected endpoint.
// Αν το JWT δεν είναι έγκυρο, σταματάει εδώ και επιστρέφει 401.
// Αν είναι έγκυρο, επιστρέφει τα claims (ποιος είναι logged in).
// ============================================================
function require_auth(): array {
    // Διαβάζουμε το Authorization header από το request
    // Μορφή: "Authorization: Bearer eyJhbGci..."
    // Το REDIRECT_ χρειάζεται λόγω quirk του Apache mod_rewrite
    // (χωρίς το .htaccess workaround, το header εξαφανίζεται)
    $header = $_SERVER['HTTP_AUTHORIZATION']
           ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
           ?? '';

    // Αν δεν υπάρχει token καθόλου → 401 Unauthorized
    if (!str_starts_with($header, 'Bearer ')) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    // Αφαιρούμε το "Bearer " prefix (7 χαρακτήρες) για να πάρουμε μόνο το token
    $token  = substr($header, 7);

    // Επαληθεύουμε το token — αν είναι λάθος ή ληγμένο, επιστρέφει null
    $claims = jwt_decode($token);
    if ($claims === null) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token']);
        exit;
    }

    // Επιστρέφουμε τα claims: ['sub' => alumni_id, 'iat' => ..., 'exp' => ...]
    // Το 'sub' (subject) είναι το ID του logged-in αποφοίτου
    return $claims;
}
