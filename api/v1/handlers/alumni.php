<?php
// ============================================================
// ΠΑΡΟΥΣΙΑΣΗ — Handlers για αποφοίτους
// Περιέχει: εγγραφή, count, get_all, search
// ============================================================

// Endpoint #1 — Εγγραφή αποφοίτου
function handle_register(): void {
    // Διαβάζουμε το JSON body του request (αυτό που έστειλε ο browser)
    $body = json_decode(file_get_contents('php://input'), true);

    // Validation: ελέγχουμε ότι όλα τα υποχρεωτικά πεδία υπάρχουν
    $required = ['first_name', 'last_name', 'email', 'password', 'entry_year', 'graduation_year'];
    foreach ($required as $field) {
        if (empty($body[$field])) {
            http_response_code(400);  // Bad Request
            echo json_encode(['error' => "Field '$field' is required"]);
            return;
        }
    }

    $db = get_db();

    // Ποτέ δεν αποθηκεύουμε plaintext passwords!
    // password_hash με bcrypt: ακόμα και αν διαρρεύσει η βάση,
    // τα passwords είναι μη αναγνώσιμα
    $hash = password_hash($body['password'], PASSWORD_BCRYPT);

    try {
        // Prepared statement: τα ? αντικαθίστανται από την PDO ασφαλώς
        // Αυτό αποτρέπει SQL Injection (κάποιος να γράψει SQL στα πεδία)
        $stmt = $db->prepare(
            'INSERT INTO alumni (first_name, last_name, email, password_hash, entry_year, graduation_year)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $body['first_name'], $body['last_name'], $body['email'],
            $hash, (int)$body['entry_year'], (int)$body['graduation_year']
        ]);
        http_response_code(201);  // 201 Created (όχι 200 OK)
        echo json_encode(['id' => (int)$db->lastInsertId()]);
    } catch (PDOException $e) {
        // Αν το email υπάρχει ήδη (UNIQUE constraint), η PDO ρίχνει exception
        http_response_code(409);  // 409 Conflict
        echo json_encode(['error' => 'Email already registered']);
    }
}

// Endpoint #3 — Πλήθος αποφοίτων
// Επιστρέφει: {"count": 14}
function handle_count(): void {
    $db  = get_db();
    $row = $db->query('SELECT COUNT(*) AS total FROM alumni')->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['count' => (int)$row['total']]);
}

// Endpoint #5 — Όλοι οι απόφοιτοι με την τρέχουσα εργασία τους
// Χρησιμοποιείται από το frontend για να βάλει τους markers στον χάρτη
function handle_get_all(): void {
    $db   = get_db();
    $rows = $db->query(
        // LEFT JOIN: παίρνουμε ΟΛΑ τα alumni, ακόμα και αν δεν έχουν τρέχουσα εργασία
        // (αντί για INNER JOIN που θα απέκλειε αυτούς χωρίς job)
        // Η συνθήκη "j.is_current = 1" μπαίνει ΜΕΣΑστο ON για να μην γίνει INNER JOIN
        'SELECT a.id, a.first_name, a.last_name, a.email, a.entry_year, a.graduation_year,
                j.id AS job_id, j.company, j.position, j.country, j.city,
                j.latitude, j.longitude, j.start_date
         FROM alumni a
         LEFT JOIN jobs j ON j.alumni_id = a.id AND j.is_current = 1'
    )->fetchAll(PDO::FETCH_ASSOC);

    // PDO επιστρέφει όλα ως strings — τα μετατρέπουμε στους σωστούς τύπους
    // ώστε το JSON να έχει 52.37 (number) και όχι "52.37" (string)
    foreach ($rows as &$r) {
        $r['id']              = (int)$r['id'];
        $r['entry_year']      = (int)$r['entry_year'];
        $r['graduation_year'] = (int)$r['graduation_year'];
        $r['job_id']          = $r['job_id'] !== null ? (int)$r['job_id'] : null;
        $r['latitude']        = $r['latitude']  !== null ? (float)$r['latitude']  : null;
        $r['longitude']       = $r['longitude'] !== null ? (float)$r['longitude'] : null;
    }
    unset($r);  // αποφεύγουμε side effects από το by-reference loop

    echo json_encode($rows);
}

// Endpoint #8 — Αναζήτηση με κριτήρια + pagination + JSON/XML
function handle_search(): void {
    $db     = get_db();
    $where  = [];   // κομμάτια του WHERE clause
    $params = [];   // τιμές για τα prepared statement placeholders (?)

    // Χτίζουμε δυναμικά το WHERE clause ανάλογα με τα query parameters
    // που έστειλε ο χρήστης — μόνο αυτά που έχουν τιμή προστίθενται
    if (!empty($_GET['last_name'])) {
        $where[]  = 'a.last_name LIKE ?';
        $params[] = '%' . $_GET['last_name'] . '%';  // % = wildcard (οποιοιδήποτε χαρακτήρες)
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

    // Αν δεν δόθηκε κανένα κριτήριο, δεν υπάρχει WHERE clause
    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // Pagination — ανά 4 αποτελέσματα (όπως ζητά η εκφώνηση)
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 4;
    $offset = ($page - 1) * $limit;  // σελίδα 2 → offset 4, σελίδα 3 → offset 8

    // Πρώτα μετράμε το ΣΥΝΟΛΟ για να ξέρουμε πόσες σελίδες υπάρχουν
    $countStmt = $db->prepare(
        "SELECT COUNT(*) FROM alumni a LEFT JOIN jobs j ON j.alumni_id = a.id AND j.is_current = 1 $whereSQL"
    );
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    // Μετά παίρνουμε τα αποτελέσματα της τρέχουσας σελίδας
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

    // Meta πληροφορίες για το pagination (χρήσιμο στο frontend)
    $meta   = ['total' => $total, 'page' => $page, 'per_page' => $limit, 'pages' => (int)ceil($total / $limit)];
    $format = strtolower($_GET['format'] ?? 'json');

    if ($format === 'xml') {
        // Αλλάζουμε το Content-Type header σε XML
        // (ο browser/client ξέρει έτσι τι είδους δεδομένα παίρνει)
        header('Content-Type: application/xml; charset=utf-8');

        // SimpleXMLElement: ενσωματωμένη PHP κλάση για δημιουργία XML
        $xml = new SimpleXMLElement('<alumni/>');
        $meta_node = $xml->addChild('meta');
        $meta_node->addChild('total', $meta['total']);
        $meta_node->addChild('page',  $meta['page']);
        $meta_node->addChild('pages', $meta['pages']);
        foreach ($rows as $row) {
            $node = $xml->addChild('alumnus');
            foreach ($row as $key => $val) {
                // htmlspecialchars: αποφεύγει broken XML αν τα δεδομένα έχουν < > & κλπ.
                $node->addChild($key, htmlspecialchars((string)($val ?? '')));
            }
        }
        echo $xml->asXML();
    } else {
        // JSON response (default)
        echo json_encode(['meta' => $meta, 'data' => $rows]);
    }
}
