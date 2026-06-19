<?php
// ============================================================
// ΠΑΡΟΥΣΙΑΣΗ — Handlers για εργασίες (jobs)
// Περιέχει: get_jobs, add_job, delete_job, update_job
// ============================================================

// Endpoint #4 — Λήψη εργασιών συγκεκριμένου αποφοίτου
// Δεν απαιτεί authentication — είναι δημόσια
function handle_get_jobs(int $alumni_id): void {
    $db   = get_db();
    $stmt = $db->prepare(
        // Ταξινομούμε: πρώτα η τρέχουσα εργασία (is_current=1), μετά οι παλιότερες
        'SELECT id, company, position, country, city, latitude, longitude,
                start_date, end_date, is_current
         FROM jobs WHERE alumni_id = ? ORDER BY is_current DESC, start_date DESC'
    );
    $stmt->execute([$alumni_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Type casting: PDO επιστρέφει strings, εμείς θέλουμε σωστούς τύπους στο JSON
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
    // require_auth() είναι ο guard: ελέγχει JWT και επιστρέφει claims
    // ή σταματάει με 401 αν το token λείπει/έληξε/είναι λάθος
    $claims = require_auth();

    // Authorization check: ο logged-in χρήστης μπορεί να προσθέσει εργασία
    // ΜΟΝΟ στο δικό του profile.
    // claims['sub'] = ID του logged-in αποφοίτου (από το JWT)
    // (int) cast: αποφεύγει bugs από string/int σύγκριση ("5" !== 5)
    if ((int)$claims['sub'] !== $alumni_id) {
        http_response_code(403);  // 403 Forbidden (≠ 401 Unauthorized: ξέρουμε ποιος είναι, αλλά δεν επιτρέπεται)
        echo json_encode(['error' => 'Forbidden']);
        return;
    }

    $body     = json_decode(file_get_contents('php://input'), true);
    $required = ['company', 'position', 'country', 'city', 'latitude', 'longitude', 'start_date'];
    foreach ($required as $f) {
        // isset δεν αρκεί: το "0" είναι falsy αλλά valid τιμή για latitude/longitude
        if (empty($body[$f]) && $body[$f] !== '0') {
            http_response_code(400);
            echo json_encode(['error' => "Field '$f' required"]);
            return;
        }
    }

    $db        = get_db();
    $isCurrent = isset($body['is_current']) ? (int)$body['is_current'] : 0;

    // Κανόνας: κάθε απόφοιτος μπορεί να έχει ΜΟΝΟ μία "τρέχουσα" εργασία.
    // Αν η νέα εργασία είναι τρέχουσα, μηδενίζουμε πρώτα όλες τις άλλες.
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
    http_response_code(201);  // 201 Created
    echo json_encode(['id' => (int)$db->lastInsertId()]);
}

// Endpoint #6 — Διαγραφή εργασίας (απαιτεί auth)
function handle_delete_job(int $job_id): void {
    $claims = require_auth();

    $db   = get_db();
    // Η συνθήκη "AND alumni_id = ?" είναι κρίσιμη για security:
    // εξασφαλίζει ότι κανείς δεν μπορεί να διαγράψει εργασίες ΑΛΛΟΥ αποφοίτου
    // ακόμα και αν γνωρίζει το job_id
    $stmt = $db->prepare('DELETE FROM jobs WHERE id = ? AND alumni_id = ?');
    $stmt->execute([$job_id, (int)$claims['sub']]);

    // rowCount() = πόσες γραμμές επηρεάστηκαν
    // 0 σημαίνει: είτε το job δεν υπάρχει, είτε δεν ανήκει σε αυτόν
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

    // Whitelist των πεδίων που επιτρέπεται να αλλαχτούν
    // Αποτρέπει κάποιον να αλλάξει πεδία όπως alumni_id
    $allowed = ['company', 'position', 'country', 'city', 'latitude', 'longitude',
                'start_date', 'end_date', 'is_current'];
    $set     = [];   // "company = ?", "position = ?" κλπ.
    $params  = [];   // οι αντίστοιχες τιμές

    // Χτίζουμε δυναμικά το SET clause — μόνο τα πεδία που έστειλε ο χρήστης
    // (partial update: δεν χρειάζεται να στείλει όλα τα πεδία, μόνο αυτά που θέλει)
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

    // Αν αλλάζουμε αυτή σε τρέχουσα, πρέπει πρώτα να αφαιρέσουμε το flag
    // από τυχόν άλλη τρέχουσα εργασία του ίδιου αποφοίτου
    // "AND id != ?" εξαιρεί τη δική μας εργασία (αυτή που ενημερώνουμε)
    if (isset($body['is_current']) && (int)$body['is_current'] === 1) {
        $db = get_db();
        $db->prepare('UPDATE jobs SET is_current = 0 WHERE alumni_id = ? AND id != ?')
           ->execute([$alumniId, $job_id]);
    }

    // Προσθέτουμε στο τέλος των params το job_id και alumni_id για το WHERE
    $params[] = $job_id;
    $params[] = $alumniId;

    $db   = get_db();
    $stmt = $db->prepare('UPDATE jobs SET ' . implode(', ', $set) . ' WHERE id = ? AND alumni_id = ?');
    $stmt->execute($params);

    // Και εδώ, "AND alumni_id = ?" εξασφαλίζει ότι κάποιος δεν μπορεί
    // να τροποποιήσει εργασίες άλλου αποφοίτου
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found or not yours']);
        return;
    }
    echo json_encode(['success' => true]);
}
