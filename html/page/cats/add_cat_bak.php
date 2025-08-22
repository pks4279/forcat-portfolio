<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

function load_env_safely(): array {
    $candidates = [
        '/var/www/backend/.env',   
        '/var/www/html/.env',     
        __DIR__ . '/../../.env',
    ];
    foreach ($candidates as $p) {
        if (is_readable($p)) {
            $parsed = @parse_ini_file($p, false, INI_SCANNER_TYPED);
            if (is_array($parsed)) return $parsed;
        }
    }
    return [];
}
function envv(string $key, $default=null) {
    $v = getenv($key);
    return ($v !== false && $v !== '') ? $v : $default;
}
function pick(array $env, array $keys, $default=null) {
    foreach ($keys as $k) {
        $v = envv($k, $env[$k] ?? null);
        if ($v !== null && $v !== '') return $v;
    }
    return $default;
}
function decode_jwt_unsafe(?string $jwt) {
    if (!$jwt) return null;
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return null;
    $payload = strtr($parts[1], '-_', '+/');                     
    $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);     
    $decoded = base64_decode($payload);
    return $decoded !== false ? json_decode($decoded, true) : null;
}
function json_fail(int $code, string $msg, array $extra = []): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $msg] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_fail(405, 'Method Not Allowed');
}
$jwt   = $_COOKIE['access_token'] ?? '';
$data  = decode_jwt_unsafe($jwt) ?: [];
$email = is_array($data) ? ($data['sub'] ?? null) : null;
if (!$email) {
    json_fail(401, 'Unauthorized');
}

$env  = load_env_safely();
$host = pick($env, ['POSTGRES_HOST','DB_HOST','PGHOST']);
$port = pick($env, ['POSTGRES_PORT','DB_PORT','PGPORT'], '5432'); 
$db   = pick($env, ['POSTGRES_DB','DB_NAME','PGDATABASE']);
$user = pick($env, ['POSTGRES_USER','DB_USER','PGUSER']);
$pass = pick($env, ['POSTGRES_PASSWORD','DB_PASSWORD','PGPASSWORD']);
$ssl  = pick($env, ['POSTGRES_SSLMODE','DB_SSLMODE']);          

if (!$host || !$db || !$user) {
    json_fail(500, 'DB 설정이 비어있습니다. (.env/ENV 확인)');
}
if (!extension_loaded('pdo_pgsql')) {
    json_fail(500, 'PHP pdo_pgsql 드라이버가 로드되지 않았습니다.');
}

$dsn = "pgsql:host={$host};port={$port};dbname={$db}" . ($ssl ? ";sslmode={$ssl}" : "");
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE  => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT  => 5,
    ]);
} catch (Throwable $e) {
    error_log("DB Connect Error: ".$e->getMessage());
    json_fail(500, 'DB 연결 실패', ['detail' => $e->getMessage()]);
}

try {
    $stmt = $pdo->prepare('SELECT id FROM "users" WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$userRow) {
        json_fail(403, 'User not found.');
    }
    $userId = (int)$userRow['id'];
} catch (Throwable $e) {
    error_log("DB Query Error (find user): ".$e->getMessage());
    json_fail(500, 'DB 오류(사용자 조회 실패)');
}


$profile_image = '/static/img/default-cat.png'; 

if (isset($_FILES['profile_image_file']) && $_FILES['profile_image_file']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '/var/www/html/static/uploads/'; 
    $upload_url_path = '/static/uploads/';

    if (!is_dir($upload_dir)) {
        @mkdir($upload_dir, 0775, true);
    }

    $tmp_name = $_FILES['profile_image_file']['tmp_name'];
    $original_name = $_FILES['profile_image_file']['name'] ?? 'upload.bin';
    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

    $allowed = ['jpg','jpeg','png','webp','gif'];
    if (!in_array($ext, $allowed, true)) {
        json_fail(400, '허용되지 않은 이미지 형식입니다.');
    }

    $safe_username = preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $email)[0] ?? 'user');
    $timestamp = date("Ymd_His");
    $new_filename = "manage_{$safe_username}_{$timestamp}.{$ext}";
    $target_path = $upload_dir . $new_filename;

    if (!move_uploaded_file($tmp_name, $target_path)) {
        json_fail(500, '이미지 업로드 실패');
    }
    @chmod($target_path, 0644);
    $profile_image = $upload_url_path . $new_filename;
}

$name       = trim((string)($_POST['name']  ?? ''));
$breed      = trim((string)($_POST['breed'] ?? ''));
$birth_date = $_POST['birth_date'] ?? null; // 'YYYY-MM-DD' 기대
$gender     = trim((string)($_POST['gender'] ?? ''));
$weight     = isset($_POST['weight']) && $_POST['weight'] !== '' ? (float)$_POST['weight'] : null;

if ($name === '' || $gender === '') {
    json_fail(400, '필수 값이 누락되었습니다. (name, gender)');
}

if ($birth_date !== null && $birth_date !== '') {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth_date)) {
        json_fail(400, 'birth_date 형식이 올바르지 않습니다. (YYYY-MM-DD)');
    }
} else {
    $birth_date = null;
}

// 쿼리
try {
    $sql = '
        INSERT INTO cats (user_id, name, breed, birth_date, gender, weight, profile_image)
        VALUES (:user_id, :name, :breed, :birth_date, :gender, :weight, :profile_image)
        RETURNING id
    ';
    $insert = $pdo->prepare($sql);
    $insert->execute([
        'user_id'       => $userId,
        'name'          => $name,
        'breed'         => $breed,
        'birth_date'    => $birth_date,
        'gender'        => $gender,
        'weight'        => $weight,
        'profile_image' => $profile_image,
    ]);
    $newId = (int)($insert->fetchColumn() ?: 0);

    echo json_encode([
        'ok'   => true,
        'id'   => $newId,
        'msg'  => '고양이가 등록되었습니다!',
        'item' => [
            'user_id'       => $userId,
            'name'          => $name,
            'breed'         => $breed,
            'birth_date'    => $birth_date,
            'gender'        => $gender,
            'weight'        => $weight,
            'profile_image' => $profile_image,
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    error_log("DB Insert Error: " . $e->getMessage());
    json_fail(500, 'DB 오류(INSERT 실패)', ['detail' => $e->getMessage()]);
}
