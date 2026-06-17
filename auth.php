<?php
require_once __DIR__ . '/jwt.php';

// Επιστρέφει τα claims του JWT αν είναι έγκυρο, αλλιώς τερματίζει με 401
function require_auth(): array {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    // Format: "Bearer <token>"
    if (!str_starts_with($header, 'Bearer ')) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    $token  = substr($header, 7);
    $claims = jwt_decode($token);
    if ($claims === null) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token']);
        exit;
    }
    return $claims;
}
