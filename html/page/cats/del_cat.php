<?php
// page/cats/del_cat.php
// JWT 토큰에서 유저 정보 추출
function decode_jwt_unsafe($jwt) {
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return null;
    $payload = $parts[1];
    $decoded = base64_decode(strtr($payload, '-_', '+/'));
    return json_decode($decoded, true);
}

// JWT에서 유저 정보 추출
$jwt = $_COOKIE['access_token'] ?? '';
$data = decode_jwt_unsafe($jwt);
$email = $data['sub'] ?? null;

if (!$email) {
    http_response_code(401);
    echo "Unauthorized";
    exit;
}

// DB 연결
$env = parse_ini_file('/var/www/backend/.env');
$dsn  = "pgsql:host={$env['POSTGRES_HOST']};port={$env['POSTGRES_PORT']};dbname={$env['POSTGRES_DB']}";
$user = $env['POSTGRES_USER'];
$pass = $env['POSTGRES_PASSWORD'];

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 유저 ID 가져오기
    $stmt = $pdo->prepare('SELECT id FROM "users" WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$userRow) {
        http_response_code(403);
        echo "User not found.";
        exit;
    }

    $userId = $userRow['id'];

    // 삭제할 고양이 ID
    $catId = $_POST['cat_id'] ?? null;
    if (!$catId) {
        http_response_code(400);
        echo "Missing cat_id";
        exit;
    }

    // 해당 유저 소유의 고양이인지 확인 후 삭제
    $delete = $pdo->prepare('DELETE FROM cats WHERE id = :cat_id AND user_id = :user_id');
    $delete->execute([
        'cat_id' => $catId,
        'user_id' => $userId
    ]);

    header('Location: /page/cats/manage-cats.php');
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    echo "DB Error: " . $e->getMessage();
}
