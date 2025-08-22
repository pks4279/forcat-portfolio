<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!$email) {
        $error = '이메일을 입력해주세요.';
    } else {
        $postData = json_encode(['email' => $email]);
        $lambdaUrl = 'https://zcac087jh4.execute-api.ap-northeast-2.amazonaws.com/prod/send-otp';

        $ch = curl_init($lambdaUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: forcat-lambda-token',
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

        $response = curl_exec($ch);
        curl_close($ch);

        // 👇 응답 확인은 생략하고 무조건 이동
        header('Location: /page/auth/verify_otp.php?email=' . urlencode($email));
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8" />
    <title>ForCat - 인증 코드 요청</title>
    <link rel="stylesheet" href="/static/css/login.css" />
</head>
<body>
<div class="card">
    <div class="cat-icon">🔐</div>
    <h1 class="title">인증 코드 요청</h1>
    <p class="subtitle">이메일을 입력하시면 인증 코드를 보내드릴게요.</p>

    <?php if (!empty($error)): ?>
        <p class="message error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="request_otp.php">
        <div class="form-group">
            <label class="form-label">📧 이메일 주소</label>
            <input type="email" class="form-input" name="email" placeholder="meow@example.com" required />
        </div>
        <button type="submit" class="submit-btn">📨 인증 코드 보내기</button>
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

