<?php
// page/auth/request_otp.php

$email = $_POST['email'] ?? null;
$error = '';

if (!$email) {
    $error = '이메일을 입력해주세요.';
} else {
    // AWS API Gateway 엔드포인트 URL로 변경해야 합니다.
    // 이 엔드포인트는 OTP를 생성하고 이메일을 발송하는 Lambda 함수를 트리거합니다.
    $api_endpoint = 'https://zcac087jh4.execute-api.ap-northeast-2.amazonaws.com/prod/send-otp';

    $data = json_encode(['email' => $email]);
    
    // cURL을 사용해 Lambda API 호출
    $ch = curl_init($api_endpoint);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $response_data = json_decode($response, true);

    // Lambda 호출 성공 시 OTP 입력 페이지로 리디렉션
    if ($http_code >= 200 && $http_code < 300) {
        header("Location: /page/auth/verify_otp.php?email=" . urlencode($email));
        exit;
    } else {
        // 오류 응답을 처리합니다.
        $error = $response_data['body'] ?? "이메일 발송에 실패했습니다. (HTTP 코드: {$http_code})";
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>ForCat - 인증 코드 요청</title>
    <link rel="stylesheet" href="/static/css/login.css">
</head>
<body>
<div class="card">
    <div class="cat-icon">🔒</div>
    <h1 class="title">인증 코드 요청</h1>
    <p class="subtitle">이메일을 입력하시면 인증 코드를 보내드릴게요.</p>

    <?php if (!empty($error)): ?>
        <p class="message error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="request_otp.php">
        <div class="form-group">
            <label class="form-label">📧 이메일 주소</label>
            <input type="email" class="form-input" name="email" placeholder="meow@example.com" required>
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
