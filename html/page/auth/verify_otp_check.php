<?php
$email = $_POST['email'] ?? null;
$otp = $_POST['otp'] ?? null;

if (!$email || !$otp) {
    die('이메일과 OTP를 입력해주세요.');
}

$lambdaUrl = 'arn:aws:lambda:ap-northeast-2:532887412934:function:send_otp';

$payload = json_encode(['email' => $email, 'otp' => $otp]);

$ch = curl_init($lambdaUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    header("Location: /page/auth/reset_password_form.php?email=" . urlencode($email));
    exit;
} else {
    echo '인증 실패. 다시 시도해주세요.';
}
?>

