<?php
// page/cats/edit_cat.php
function decode_jwt_unsafe($jwt) {
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return null;
    $payload = $parts[1];
    $decoded = base64_decode(strtr($payload, '-_', '+/'));
    return json_decode($decoded, true);
}

$jwt = $_COOKIE['access_token'] ?? '';
$data = decode_jwt_unsafe($jwt);
$email = $data['sub'] ?? null;

if (!$email) {
    http_response_code(401);
    echo "Unauthorized";
    exit;
}

$env = parse_ini_file('/var/www/backend/.env');
$dsn  = "pgsql:host={$env['POSTGRES_HOST']};port={$env['POSTGRES_PORT']};dbname={$env['POSTGRES_DB']}";
$user = $env['POSTGRES_USER'];
$pass = $env['POSTGRES_PASSWORD'];

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 사용자 조회
    $stmt = $pdo->prepare('SELECT id FROM "users" WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$userRow) {
        http_response_code(403);
        echo "User not found.";
        exit;
    }

    $userId = $userRow['id'];

    // 고양이 ID 확인
    $catId = isset($_POST['cat_id']) ? intval($_POST['cat_id']) : null;
    if (!$catId) {
        http_response_code(400);
        echo "Invalid cat ID.";
        exit;
    }

    // 입력값 필터링
    $name = substr(trim($_POST['name'] ?? ''), 0, 50);
    $birth_date = $_POST['birth_date'] ?? null;
    $breed = substr(trim($_POST['breed'] ?? ''), 0, 100);
    $gender = trim($_POST['gender'] ?? '');
    $weight = isset($_POST['weight']) && is_numeric($_POST['weight']) ? floatval($_POST['weight']) : null;
    $profile_image = substr(trim($_POST['profile_image'] ?? ''), 0, 255);

    // gender 유효성 검사
    $allowedGenders = ['수컷', '암컷', '수컷 (중성화)', '암컷 (중성화)'];
    if (!in_array($gender, $allowedGenders)) {
        http_response_code(400);
        echo "Invalid gender value";
        exit;
    }

    // 업데이트 실행
    $update = $pdo->prepare('
        UPDATE cats
        SET name = :name,
            breed = :breed,
            birth_date = :birth_date,
            gender = :gender,
            weight = :weight,
            profile_image = :profile_image
        WHERE id = :cat_id AND user_id = :user_id
    ');

    $update->execute([
        'name' => $name,
        'breed' => $breed,
        'birth_date' => $birth_date,
        'gender' => $gender,
        'weight' => $weight,
        'profile_image' => $profile_image,
        'cat_id' => $catId,
        'user_id' => $userId
    ]);

    // 성공 시 리다이렉션
    header('Location: /page/cats/manage-cats.php');
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    echo "DB Error: " . $e->getMessage();
}
