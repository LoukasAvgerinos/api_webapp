<?php
// Endpoint #1 — Εγγραφή αποφοίτου
function handle_register(): void {
    $body = json_decode(file_get_contents('php://input'), true);

    $required = ['first_name', 'last_name', 'email', 'password', 'entry_year', 'graduation_year'];
    foreach ($required as $field) {
        if (empty($body[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Field '$field' is required"]);
            return;
        }
    }

    $db   = get_db();
    $hash = password_hash($body['password'], PASSWORD_BCRYPT);

    try {
        $stmt = $db->prepare(
            'INSERT INTO alumni (first_name, last_name, email, password_hash, entry_year, graduation_year)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $body['first_name'], $body['last_name'], $body['email'],
            $hash, (int)$body['entry_year'], (int)$body['graduation_year']
        ]);
        http_response_code(201);
        echo json_encode(['id' => (int)$db->lastInsertId()]);
    } catch (PDOException $e) {
        http_response_code(409);
        echo json_encode(['error' => 'Email already registered']);
    }
}

// Endpoint #3 — Πλήθος αποφοίτων
function handle_count(): void {
    $db  = get_db();
    $row = $db->query('SELECT COUNT(*) AS total FROM alumni')->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['count' => (int)$row['total']]);
}

// Endpoint #5 — Όλοι οι αποφόιτοι με την τρέχουσα εργασία τους
function handle_get_all(): void {
    $db   = get_db();
    $rows = $db->query(
        'SELECT a.id, a.first_name, a.last_name, a.email, a.entry_year, a.graduation_year,
                j.id AS job_id, j.company, j.position, j.country, j.city,
                j.latitude, j.longitude, j.start_date
         FROM alumni a
         LEFT JOIN jobs j ON j.alumni_id = a.id AND j.is_current = 1'
    )->fetchAll(PDO::FETCH_ASSOC);

    // Cast numeric fields
    foreach ($rows as &$r) {
        $r['id']              = (int)$r['id'];
        $r['entry_year']      = (int)$r['entry_year'];
        $r['graduation_year'] = (int)$r['graduation_year'];
        $r['job_id']          = $r['job_id'] !== null ? (int)$r['job_id'] : null;
        $r['latitude']        = $r['latitude']  !== null ? (float)$r['latitude']  : null;
        $r['longitude']       = $r['longitude'] !== null ? (float)$r['longitude'] : null;
    }
    unset($r);

    echo json_encode($rows);
}

// Endpoint #8 — Αναζήτηση με κριτήρια + pagination + JSON/XML
function handle_search(): void {
    $db     = get_db();
    $where  = [];
    $params = [];

    if (!empty($_GET['last_name'])) {
        $where[]  = 'a.last_name LIKE ?';
        $params[] = '%' . $_GET['last_name'] . '%';
    }
    if (!empty($_GET['entry_year'])) {
        $where[]  = 'a.entry_year = ?';
        $params[] = (int)$_GET['entry_year'];
    }
    if (!empty($_GET['graduation_year'])) {
        $where[]  = 'a.graduation_year = ?';
        $params[] = (int)$_GET['graduation_year'];
    }
    if (!empty($_GET['country'])) {
        $where[]  = 'j.country LIKE ?';
        $params[] = '%' . $_GET['country'] . '%';
    }

    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 4;
    $offset = ($page - 1) * $limit;

    $countStmt = $db->prepare(
        "SELECT COUNT(*) FROM alumni a LEFT JOIN jobs j ON j.alumni_id = a.id AND j.is_current = 1 $whereSQL"
    );
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $db->prepare(
        "SELECT a.id, a.first_name, a.last_name, a.email, a.entry_year, a.graduation_year,
                j.company, j.position, j.country, j.city
         FROM alumni a
         LEFT JOIN jobs j ON j.alumni_id = a.id AND j.is_current = 1
         $whereSQL
         LIMIT $limit OFFSET $offset"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $meta   = ['total' => $total, 'page' => $page, 'per_page' => $limit, 'pages' => (int)ceil($total / $limit)];
    $format = strtolower($_GET['format'] ?? 'json');

    if ($format === 'xml') {
        header('Content-Type: application/xml; charset=utf-8');
        $xml = new SimpleXMLElement('<alumni/>');
        $meta_node = $xml->addChild('meta');
        $meta_node->addChild('total', $meta['total']);
        $meta_node->addChild('page',  $meta['page']);
        $meta_node->addChild('pages', $meta['pages']);
        foreach ($rows as $row) {
            $node = $xml->addChild('alumnus');
            foreach ($row as $key => $val) {
                $node->addChild($key, htmlspecialchars((string)($val ?? '')));
            }
        }
        echo $xml->asXML();
    } else {
        echo json_encode(['meta' => $meta, 'data' => $rows]);
    }
}
