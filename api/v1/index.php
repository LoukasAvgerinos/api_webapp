<?php
// ============================================================
// ΠΑΡΟΥΣΙΑΣΗ — Router (δρομολογητής)
//
// Αυτό είναι το "κεντρικό τηλεφωνικό κέντρο" του API.
// Κάθε request που έρχεται από τον browser περνάει από εδώ.
// Κοιτάει: (1) τη μέθοδο GET/POST/PUT/DELETE και (2) το URL path
// και αποφασίζει ποια συνάρτηση να καλέσει.
//
// Πώς φτάνει το request εδώ:
//   Browser → Apache → .htaccess (rewrite) → index.php
// ============================================================

// Φορτώνουμε όλα τα αρχεία που χρειαζόμαστε
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/middleware/jwt.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/handlers/alumni.php';
require_once __DIR__ . '/handlers/jobs.php';
require_once __DIR__ . '/handlers/auth_handler.php';

// CORS headers: επιτρέπουμε AJAX calls από οποιοδήποτε domain
// Χωρίς αυτά, ο browser "μπλοκάρει" τα requests για λόγους ασφαλείας
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Preflight: ο browser στέλνει OPTIONS πριν το πραγματικό request
// για να ελέγξει αν το CORS επιτρέπεται — απαντάμε 204 (No Content)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Παίρνουμε τη μέθοδο (GET, POST, κλπ.)
$method = $_SERVER['REQUEST_METHOD'];

// Παίρνουμε το path αφαιρώντας το query string (?page=1&format=json)
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Αφαιρούμε το prefix /api/v1 για να δουλεύουμε με καθαρά paths:
// "/api/v1/alumni" → "/alumni",  "/api/v1/jobs/5" → "/jobs/5"
$path   = preg_replace('#^/api/v1#', '', $uri);
$path   = rtrim($path, '/') ?: '/';  // αφαιρούμε trailing slash

// ── ROUTING TABLE ────────────────────────────────────────────
// Κάθε if/elseif αντιστοιχεί σε ένα endpoint της εκφώνησης

// Endpoint #2: Login → επιστρέφει JWT token
if ($method === 'POST' && $path === '/auth/login') {
    handle_login();
}

// Endpoint #1: Εγγραφή νέου αποφοίτου
elseif ($method === 'POST' && $path === '/alumni') {
    handle_register();
}

// Endpoint #3: Πλήθος αποφοίτων — επιστρέφει {"count": 14}
elseif ($method === 'GET' && $path === '/alumni/count') {
    handle_count();
}

// Endpoint #8: Αναζήτηση με κριτήρια + pagination + JSON/XML
// ΠΡΟΣΟΧΗ: πρέπει να ελέγχεται ΠΡΙΝ το /alumni γιατί αλλιώς
// το /alumni/search θα ταίριαζε λάθος
elseif ($method === 'GET' && $path === '/alumni/search') {
    handle_search();
}

// Endpoint #5: Όλοι οι απόφοιτοι με την τρέχουσα εργασία τους
elseif ($method === 'GET' && $path === '/alumni') {
    handle_get_all();
}

// Endpoint #4: Εργασίες συγκεκριμένου αποφοίτου
// preg_match εξάγει το {id} από το URL: /alumni/5/jobs → $m[1] = "5"
elseif ($method === 'GET' && preg_match('#^/alumni/(\d+)/jobs$#', $path, $m)) {
    handle_get_jobs((int)$m[1]);
}

// Προσθήκη εργασίας για συγκεκριμένο απόφοιτο (απαιτεί login)
elseif ($method === 'POST' && preg_match('#^/alumni/(\d+)/jobs$#', $path, $m)) {
    handle_add_job((int)$m[1]);
}

// Endpoint #6: Διαγραφή εργασίας (απαιτεί login)
elseif ($method === 'DELETE' && preg_match('#^/jobs/(\d+)$#', $path, $m)) {
    handle_delete_job((int)$m[1]);
}

// Endpoint #7: Τροποποίηση εργασίας (απαιτεί login)
elseif ($method === 'PUT' && preg_match('#^/jobs/(\d+)$#', $path, $m)) {
    handle_update_job((int)$m[1]);
}

// Αν κανένα pattern δεν ταίριαξε → 404 Not Found
else {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found']);
}
