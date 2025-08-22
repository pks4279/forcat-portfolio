<!-- page/auth/reset_password.php -->
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ForCat - 비밀번호 재설정</title>
    <link rel="stylesheet" href="/static/css/login.css">
</head>
<body>
    <div class="card">
        <div class="cat-icon">🔒</div>
        
        <h1 class="title">비밀번호를 잊으셨나요? 🐾</h1>
        <p class="subtitle">가입하신 이메일로 임시 비밀번호를 보내드릴게요.</p>
        <br>

        <?php if (isset($_GET['message'])): ?>
            <p class="message"><?= htmlspecialchars($_GET['message']) ?></p>
        <?php else: ?>
            <form method="POST" action="request_otp.php">
                <div class="form-group">
                    <label class="form-label">📧 이메일 주소</label>
                    <input type="email" class="form-input" name="email" placeholder="meow@example.com" required>
                </div>
                
                <button type="submit" class="submit-btn">
                    📨 인증 코드 요청
                </button>
            </form>
        <?php endif; ?>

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

