<?php
// page/cats/add_cat.php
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
    $stmt = $pdo->prepare('SELECT id FROM "users" WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$userRow) {
        http_response_code(403);
        echo "User not found.";
        exit;
    }

    $userId = $userRow['id'];

    $profile_image = '/static/img/default-cat.png';


    if (isset($_FILES['profile_image_file']) && $_FILES['profile_image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '/var/www/backend/static/uploads/';
        $upload_url_path = '/static/uploads/'; 
        $tmp_name = $_FILES['profile_image_file']['tmp_name'];
        $original_ext = pathinfo($_FILES['profile_image_file']['name'], PATHINFO_EXTENSION);
        $ext = strtolower($original_ext);
        $safe_username = preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $email)[0]);
        $timestamp = date("Ymd_His");
        $new_filename = "manage_{$safe_username}_{$timestamp}." . $ext;
        $target_path = $upload_dir . $new_filename;
    
        if (move_uploaded_file($tmp_name, $target_path)) {
            $profile_image = $upload_url_path . $new_filename;
        }
    }

    $name = $_POST['name'] ?? '';
    $breed = $_POST['breed'] ?? '';
    $birth_date = $_POST['birth_date'] ?? null;
    $gender = $_POST['gender'] ?? '';
    $weight = isset($_POST['weight']) && $_POST['weight'] !== '' ? floatval($_POST['weight']) : null;
    $notes = $_POST['notes'] ?? '';
    $insert = $pdo->prepare('
        INSERT INTO cats (user_id, name, breed, birth_date, gender, weight, profile_image)
        VALUES (:user_id, :name, :breed, :birth_date, :gender, :weight, :profile_image)
    ');

    $insert->execute([
        'user_id' => $userId,
        'name' => $name,
        'breed' => $breed,
        'birth_date' => $birth_date,
        'gender' => $gender,
        'weight' => $weight,
        'profile_image' => $profile_image
    ]);
    header('Location: /page/cats/manage-cats.php');
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    echo "DB Error: " . $e->getMessage();
}
