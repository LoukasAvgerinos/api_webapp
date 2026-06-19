<?php
// ============================================================
// ΠΑΡΟΥΣΙΑΣΗ — JWT (JSON Web Token)
//
// Το JWT είναι ένα string με 3 μέρη χωρισμένα με τελεία:
//   header.payload.signature
//
// Παράδειγμα:
//   eyJhbGci...  .  eyJzdWIiOjF9  .  HMAC_signature
//   (αλγόριθμος)    (δεδομένα)        (υπογραφή)
//
// Ο SERVER φτιάχνει το token στο login και το στέλνει στον browser.
// Ο BROWSER το αποθηκεύει (localStorage) και το στέλνει σε κάθε
// authenticated request μέσα στο header:  Authorization: Bearer <token>
// Ο SERVER επαληθεύει μόνο την υπογραφή — δεν κρατάει sessions.
// ============================================================

// Μυστικό κλειδί για την υπογραφή — σε production θα ήταν σε .env αρχείο
define('JWT_SECRET', 'alumni_super_secret_2024_change_in_production');

// Το token λήγει σε 1 ώρα (3600 δευτερόλεπτα)
define('JWT_EXPIRY', 3600);

// base64url: σαν το κανονικό base64 αλλά αντικαθιστά + με - και / με _
// και αφαιρεί τα = στο τέλος. Αυτό χρειάζεται γιατί +/= προκαλούν
// προβλήματα όταν το token μπει σε URL ή HTTP header.
function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string {
    return base64_decode(strtr($data, '-_', '+/'));
}

// Δημιουργία token — καλείται μετά το επιτυχές login
function jwt_encode(array $payload): string {
    // Βήμα 1: κωδικοποιούμε τον αλγόριθμο (header)
    $header  = base64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));

    // Βήμα 2: κωδικοποιούμε τα δεδομένα (π.χ. sub=alumni_id, exp=λήξη)
    $payload = base64url_encode(json_encode($payload));

    // Βήμα 3: υπογράφουμε τα δύο πρώτα μέρη με το μυστικό κλειδί
    // hash_hmac: παράγει ένα μοναδικό hash που εξαρτάται και από τα δεδομένα
    // και από το κλειδί — αν κάποιος αλλάξει έστω και 1 χαρακτήρα, το hash αλλάζει
    $sig     = base64url_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));

    // Το τελικό token: header.payload.signature
    return "$header.$payload.$sig";
}

// Επαλήθευση token — καλείται σε κάθε protected request
function jwt_decode(string $token): ?array {
    // Σπάμε το token στα 3 μέρη
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;  // δεν είναι έγκυρο JWT

    [$header, $payload, $sig] = $parts;

    // Ξαναυπολογίζουμε την υπογραφή με το ίδιο κλειδί
    $expected = base64url_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));

    // hash_equals αντί για === : αποφεύγει timing attacks
    // (αν χρησιμοποιούσαμε ===, ένας attacker θα μπορούσε να μετρήσει
    //  πόσο χρόνο παίρνει η σύγκριση για να μαντέψει χαρακτήρα-χαρακτήρα)
    if (!hash_equals($expected, $sig)) return null;  // λάθος υπογραφή → απόρριψη

    // Αποκωδικοποιούμε το payload
    $data = json_decode(base64url_decode($payload), true);

    // Ελέγχουμε αν έχει λήξει το token (exp = expiration timestamp)
    if (isset($data['exp']) && $data['exp'] < time()) return null;

    // Επιστρέφουμε τα claims (π.χ. ['sub' => 1, 'iat' => ..., 'exp' => ...])
    return $data;
}
