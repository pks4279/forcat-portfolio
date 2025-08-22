<?php
declare(strict_types=1);

function load_env_safely(): array {
    $candidates = ['/var/www/backend/.env','/var/www/html/.env', __DIR__ . '/../../.env'];
    foreach ($candidates as $p) {
        if (is_readable($p)) {
            $parsed = @parse_ini_file($p, false, INI_SCANNER_TYPED);
            if (is_array($parsed)) return $parsed;
        }
    }
    return [];
}
function envv(string $k, $d=null){ $v=getenv($k); return ($v!==false && $v!=='') ? $v : $d; }
function pick(array $env, array $keys, $default=null){
    foreach($keys as $k){ $v = envv($k, $env[$k] ?? null); if($v!==null && $v!=='') return $v; }
    return $default;
}
function decode_jwt_unsafe(?string $jwt) {
    if (!$jwt) return null;
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return null;
    $payload = $parts[1];
    $decoded = base64_decode(strtr($payload, '-_', '+/'));
    return json_decode($decoded, true);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Method Not Allowed"; exit;
}

$data  = decode_jwt_unsafe($_COOKIE['access_token'] ?? '') ?: [];
$email = is_array($data) ? ($data['sub'] ?? null) : null;
if (!$email) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

$env  = load_env_safely();
$host = pick($env, ['POSTGRES_HOST','DB_HOST','PGHOST']);
$port = pick($env, ['POSTGRES_PORT','DB_PORT','PGPORT'], '5432');
$db   = pick($env, ['POSTGRES_DB','DB_NAME','PGDATABASE']);
$user = pick($env, ['POSTGRES_USER','DB_USER','PGUSER']);
$pass = pick($env, ['POSTGRES_PASSWORD','DB_PASSWORD','PGPASSWORD']);
$ssl  = pick($env, ['POSTGRES_SSLMODE','DB_SSLMODE']);

if(!$host || !$db || !$user){ http_response_code(500); echo "DB 설정이 비어있습니다."; exit; }
if(!extension_loaded('pdo_pgsql')){ http_response_code(500); echo "pdo_pgsql 미설치"; exit; }

$dsn = "pgsql:host={$host};port={$port};dbname={$db}" . ($ssl ? ";sslmode={$ssl}" : "");
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT=>5]);
} catch (Throwable $e) {
    http_response_code(500);
    echo "DB 연결 실패: ".$e->getMessage(); exit;
}

try {
    $stmt = $pdo->prepare('SELECT id FROM "users" WHERE email = :email');
    $stmt->execute(['email'=>$email]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$userRow){ http_response_code(403); echo "User not found."; exit; }
    $userId = (int)$userRow['id'];
} catch (Throwable $e) {
    http_response_code(500);
    echo "DB 오류(사용자 조회): ".$e->getMessage(); exit;
}

$catId = isset($_POST['cat_id']) ? (int)$_POST['cat_id'] : 0;
if ($catId <= 0) { http_response_code(400); echo "Missing cat_id"; exit; }

try {
    $delete = $pdo->prepare('DELETE FROM cats WHERE id = :cat_id AND user_id = :user_id');
    $delete->execute(['cat_id'=>$catId, 'user_id'=>$userId]);
} catch (Throwable $e) {
    http_response_code(500);
    echo "DB 오류(DELETE 실패): ".$e->getMessage(); exit;
}

header('Location: /page/cats/manage-cats.php');
exit;
