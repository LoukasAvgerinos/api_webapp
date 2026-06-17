<?php
// Endpoint — Προσθήκη εργασίας (απαιτεί auth — μόνο για τον ίδιο τον αποφόιτο)
function handle_add_job(int $alumni_id): void {
    $claims = require_auth();

    // Ο logged-in χρήστης μπορεί να προσθέσει μόνο στον δικό του account
    if ($claims['sub'] !== $alumni_id) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        return;
    }

    $body = json_decode(file_get_contents('php://input'), true);
    $required = ['company', 'position', 'country', 'city', 'latitude', 'longitude', 'start_date'];
    foreach ($required as $f) {
        if (empty($body[$f])) {
            http_response_code(400);
            echo json_encode(['error' => "Field '$f' required"]);
            return;
        }
    }

    $db   = get_db();
    $stmt = $db->prepare(
        'INSERT INTO jobs (alumni_id, company, position, country, city, latitude, longitude, start_date, is_current)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $alumni_id,
        $body['company'], $body['position'], $body['country'], $body['city'],
        $body['latitude'], $body['longitude'], $body['start_date'],
        $body['is_current'] ?? 0
    ]);
    http_response_code(201);
    echo json_encode(['id' => (int)$db->lastInsertId()]);
}


function handle_get_jobs(int $alumni_id): void {
    $db   = get_db();
    $stmt = $db->prepare(
        'SELECT id, company, position, country, city, latitude, longitude,
                start_date, end_date, is_current
         FROM jobs WHERE alumni_id = ? ORDER BY is_current DESC, start_date DESC'
    );
    $stmt->execute([$alumni_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// Endpoint #6 — Διαγραφή εργασίας (απαιτεί auth — μόνο ο ίδιος ο αποφόιτος)
function handle_delete_job(int $job_id): void {
    $claims = require_auth();

    $db   = get_db();
    $stmt = $db->prepare('DELETE FROM jobs WHERE id = ? AND alumni_id = ?');
    $stmt->execute([$job_id, $claims['sub']]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found or not yours']);
        return;
    }
    echo json_encode(['success' => true]);
}

// Endpoint #7 — Τροποποίηση εργασίας (απαιτεί auth)
function handle_update_job(int $job_id): void {
    $claims = require_auth();
    $body   = json_decode(file_get_contents('php://input'), true);

    $allowed = ['company', 'position', 'country', 'city', 'latitude', 'longitude',
                'start_date', 'end_date', 'is_current'];
    $set     = [];
    $params  = [];

    foreach ($allowed as $field) {
        if (array_key_exists($field, $body)) {
            $set[]    = "$field = ?";
            $params[] = $body[$field];
        }
    }

    if (!$set) {
        http_response_code(400);
        echo json_encode(['error' => 'No fields to update']);
        return;
    }

    $params[] = $job_id;
    $params[] = $claims['sub'];

    $db   = get_db();
    $stmt = $db->prepare('UPDATE jobs SET ' . implode(', ', $set) . ' WHERE id = ? AND alumni_id = ?');
    $stmt->execute($params);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found or not yours']);
        return;
    }
    echo json_encode(['success' => true]);
}