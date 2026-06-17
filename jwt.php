<?php
// ============================================================
// Χειροκίνητη υλοποίηση JWT — χωρίς εξωτερικές βιβλιοθήκες
//
// Πώς λειτουργεί το JWT:
//   token = base64url(header) . "." . base64url(payload) . "." . base64url(signature)
//   signature = HMAC-SHA256( header + "." + payload, secret )
//
// Το μόνο που χρειαζόμαστε: hash_hmac() — ενσωματωμένο στην PHP
// ============================================================

define('JWT_SECRET', 'alumni_super_secret_2024_change_in_production');
define('JWT_EXPIRY', 3600); // 1 ώρα σε seconds

function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string {
    return base64_decode(strtr($data, '-_', '+/'));
}

function jwt_encode(array $payload): string {
    $header  = base64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64url_encode(json_encode($payload));
    $sig     = base64url_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    return "$header.$payload.$sig";
}

function jwt_decode(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;

    [$header, $payload, $sig] = $parts;

    // Επαλήθευση υπογραφής
    $expected = base64url_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    if (!hash_equals($expected, $sig)) return null;

    $data = json_decode(base64url_decode($payload), true);

    // Έλεγχος λήξης
    if (isset($data['exp']) && $data['exp'] < time()) return null;

    return $data;
}
