<?php
// Endpoint #4 — Λήψη εργασιών αποφοίτου
function handle_get_jobs(int $alumni_id): void {
    $db   = get_db();
    $stmt = $db->prepare(
        'SELECT id, company, position, country, city, latitude, longitude,
                start_date, end_date, is_current
         FROM jobs WHERE alumni_id = ? ORDER BY is_current DESC, start_date DESC'
    );
    $stmt->execute([$alumni_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['id']         = (int)$r['id'];
        $r['is_current'] = (int)$r['is_current'];
        $r['latitude']   = (float)$r['latitude'];
        $r['longitude']  = (float)$r['longitude'];
    }
    unset($r);
    echo json_encode($rows);
}

// Endpoint — Προσθήκη εργασίας (απαιτεί auth)
function handle_add_job(int $alumni_id): void {
    $claims = require_auth();

    if ((int)$claims['sub'] !== $alumni_id) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        return;
    }

    $body     = json_decode(file_get_contents('php://input'), true);
    $required = ['company', 'position', 'country', 'city', 'latitude', 'longitude', 'start_date'];
    foreach ($required as $f) {
        if (empty($body[$f]) && $body[$f] !== '0') {
            http_response_code(400);
            echo json_encode(['error' => "Field '$f' required"]);
            return;
        }
    }

    $db          = get_db();
    $isCurrent   = isset($body['is_current']) ? (int)$body['is_current'] : 0;

    // Αν η νέα εργασία είναι τρέχουσα, αφαιρούμε το flag από τις προηγούμενες
    if ($isCurrent) {
        $db->prepare('UPDATE jobs SET is_current = 0 WHERE alumni_id = ?')->execute([$alumni_id]);
    }

    $stmt = $db->prepare(
        'INSERT INTO jobs (alumni_id, company, position, country, city, latitude, longitude, start_date, is_current)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $alumni_id,
        $body['company'], $body['position'], $body['country'], $body['city'],
        (float)$body['latitude'], (float)$body['longitude'], $body['start_date'],
        $isCurrent
    ]);
    http_response_code(201);
    echo json_encode(['id' => (int)$db->lastInsertId()]);
}

// Endpoint #6 — Διαγραφή εργασίας (απαιτεί auth)
function handle_delete_job(int $job_id): void {
    $claims = require_auth();

    $db   = get_db();
    $stmt = $db->prepare('DELETE FROM jobs WHERE id = ? AND alumni_id = ?');
    $stmt->execute([$job_id, (int)$claims['sub']]);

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

    $alumniId = (int)$claims['sub'];

    // Αν γίνεται current, αφαιρούμε το flag από τις υπόλοιπες
    if (isset($body['is_current']) && (int)$body['is_current'] === 1) {
        $db = get_db();
        $db->prepare('UPDATE jobs SET is_current = 0 WHERE alumni_id = ? AND id != ?')
           ->execute([$alumniId, $job_id]);
    }

    $params[] = $job_id;
    $params[] = $alumniId;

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
