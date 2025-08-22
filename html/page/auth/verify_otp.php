<?php
// page/auth/verify_otp.php

$email = $_POST['email'] ?? null;
$otpInput = $_POST['otp'] ?? null;
$error = '';

if (!$email || !$otpInput) {
    $error = '이메일과 인증 코드를 모두 입력해주세요.';
} else {
    // AWS API Gateway 엔드포인트 URL로 변경해야 합니다.
    // 이 엔드포인트는 OTP를 검증하는 Lambda 함수를 트리거합니다.
    $api_endpoint = 'https://zcac087jh4.execute-api.ap-northeast-2.amazonaws.com/prod/verify-otp';

    $data = json_encode(['email' => $email, 'otp' => $otpInput]);
    
    // cURL을 사용해 Lambda API 호출
    $ch = curl_init($api_endpoint);
    curl_setopt($ch, CURLOP:T_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $response_data = json_decode($response, true);

    // Lambda 호출 성공 (200 OK) 시
    if ($http_code == 200) {
        // 인증 성공 시 비밀번호 재설정 페이지로 이동
        header("Location: /page/auth/reset_password_form.php?email=" . urlencode($email));
        exit;
    } else {
        // 오류 응답을 처리합니다.
        $error = $response_data['body'] ?? "OTP 인증에 실패했습니다. (HTTP 코드: {$http_code})";
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8" />
    <title>ForCat - OTP 인증 결과</title>
    <link rel="stylesheet" href="/static/css/login.css" />
</head>
<body>
<div class="card">
    <div class="cat-icon">🔒</div>
    <h1 class="title">OTP 인증 결과</h1>

    <?php if (!empty($error)): ?>
        <p class="message error"><?= htmlspecialchars($error) ?></p>
        <p class="login-link">
            👉 <a href="/page/auth/verify_otp_form.php?email=<?= urlencode($email) ?>">다시 시도하기</a>
        </p>
    <?php endif; ?>

    <div class="footer-main">
        귀하의 개인정보는 안전하게 보호됩니다.
        <div class="footer-cats">🐾 Meow-powered by ForCat 🐾</div>
    </div>
</div>
</body>
</html>

