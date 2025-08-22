<?php
$email = $_GET['email'] ?? '';
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8" />
    <title>ForCat - 비밀번호 재설정</title>
    <link rel="stylesheet" href="/static/css/login.css" />
</head>
<body>
<div class="card">
    <div class="cat-icon">🔒</div>
    <h1 class="title">비밀번호 재설정</h1>
    <p class="subtitle">새로운 비밀번호를 입력해주세요.</p>

    <form action="/page/auth/reset_password_update.php" method="POST">
        <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>" />

        <div class="form-group">
            <label class="form-label">🔑 새 비밀번호</label>
            <input type="password" class="form-input" name="new_password" placeholder="새 비밀번호" required />
        </div>

        <button type="submit" class="submit-btn">🔄 비밀번호 재설정</button>
    </form>

    <p class="login-link">
        👉 <a href="/page/auth/login.php">로그인 페이지로 돌아가기</a>
    </p>

    <div class="footer-main">
        귀하의 개인정보는 안전하게 보호됩니다.
        <div class="footer-cats">🐾 Meow-powered by ForCat 🐾</div>
    </div>
</div>
</body>
</html>

