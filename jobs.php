<?php
// Endpoint #4 — Jobs ενός αποφοίτου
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
