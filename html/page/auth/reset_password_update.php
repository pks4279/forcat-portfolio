<?php
require_once 'db.php'; // DB 연결 ($pdo 사용 가능)

$email = $_POST['email'] ?? null;
$newPassword = $_POST['new_password'] ?? null;

if (!$email || !$newPassword) {
    $error = '모든 필드를 입력해주세요.';
} else {
    try {
        // 비밀번호 해시화
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        // 비밀번호 업데이트
        $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE email = :email");
        $stmt->execute([
            ':password' => $hashedPassword,
            ':email' => $email
        ]);

        $success = '비밀번호가 성공적으로 재설정되었습니다.';
    } catch (PDOException $e) {
        $error = 'DB 오류: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8" />
    <title>ForCat - 비밀번호 재설정 결과</title>
    <link rel="stylesheet" href="/static/css/login.css" />
</head>
<body>
<div class="card">
    <div class="cat-icon">🔒</div>
    <h1 class="title">비밀번호 재설정 결과</h1>

    <?php if (!empty($error)): ?>
        <p class="message error"><?= htmlspecialchars($error) ?></p>
        <p class="login-link">
            👉 <a href="/page/auth/reset_password_form.php?email=<?= urlencode($email) ?>">다시 시도하기</a>
        </p>
    <?php else: ?>
        <p class="message success"><?= htmlspecialchars($success) ?></p>
        <p class="login-link">
            👉 <a href="/page/auth/login.php">로그인 페이지로 돌아가기</a>
        </p>
    <?php endif; ?>

    <div class="footer-main">
        귀하의 개인정보는 안전하게 보호됩니다.
        <div class="footer-cats">🐾 Meow-powered by ForCat 🐾</div>
    </div>
</div>
</body>
</html>
