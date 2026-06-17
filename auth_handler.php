<?php
function handle_login(): void {
    $body  = json_decode(file_get_contents('php://input'), true);
    $email = trim($body['email'] ?? '');
    $pass  = $body['password'] ?? '';

    if (!$email || !$pass) {
        http_response_code(400);
        echo json_encode(['error' => 'Email and password required']);
        return;
    }

    $db   = get_db();
    $stmt = $db->prepare('SELECT id, password_hash FROM alumni WHERE email = ?');
    $stmt->execute([$email]);
    $row  = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !password_verify($pass, $row['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        return;
    }

    $token = jwt_encode([
        'sub' => $row['id'],      // subject = alumni id
        'iat' => time(),          // issued at
        'exp' => time() + JWT_EXPIRY
    ]);

    echo json_encode(['token' => $token]);
}
