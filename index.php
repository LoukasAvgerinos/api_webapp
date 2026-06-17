<?php
// ============================================================
// API Router — api/v1/index.php
//
// Τρόπος σκέψης:
//   1. Παίρνουμε method (GET/POST/PUT/DELETE) και path
//   2. Αφαιρούμε το /api/v1 prefix για να έχουμε καθαρό path
//   3. Ταιριάζουμε με regex patterns → καλούμε τον σωστό handler
// ============================================================

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/middleware/jwt.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/handlers/alumni.php';
require_once __DIR__ . '/handlers/jobs.php';
require_once __DIR__ . '/handlers/auth_handler.php';

// CORS headers — απαραίτητο για AJAX calls από τον browser
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Preflight request (browser στέλνει OPTIONS πριν το actual request)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// Εξάγουμε το path αφαιρώντας το query string και το prefix
$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = preg_replace('#^/api/v1#', '', $uri);
$path = rtrim($path, '/') ?: '/';

// ---- ROUTING TABLE ----

// POST /auth/login
if ($method === 'POST' && $path === '/auth/login') {
    handle_login();
}

// POST /alumni  — εγγραφή
elseif ($method === 'POST' && $path === '/alumni') {
    handle_register();
}

// GET /alumni/count
elseif ($method === 'GET' && $path === '/alumni/count') {
    handle_count();
}

// GET /alumni/search
elseif ($method === 'GET' && $path === '/alumni/search') {
    handle_search();
}

// GET /alumni
elseif ($method === 'GET' && $path === '/alumni') {
    handle_get_all();
}

// GET /alumni/{id}/jobs
elseif ($method === 'GET' && preg_match('#^/alumni/(\d+)/jobs$#', $path, $m)) {
    handle_get_jobs((int)$m[1]);
}

// POST /alumni/{id}/jobs  — προσθήκη εργασίας
elseif ($method === 'POST' && preg_match('#^/alumni/(\d+)/jobs$#', $path, $m)) {
    handle_add_job((int)$m[1]);
}

// DELETE /jobs/{id}
elseif ($method === 'DELETE' && preg_match('#^/jobs/(\d+)$#', $path, $m)) {
    handle_delete_job((int)$m[1]);
}

// PUT /jobs/{id}
elseif ($method === 'PUT' && preg_match('#^/jobs/(\d+)$#', $path, $m)) {
    handle_update_job((int)$m[1]);
}

else {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found']);
}