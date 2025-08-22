<?php
// Toss 결제 시뮬레이터 및 API 라우터

$widgetSecretKey = "test_gsk_docs_OaPz8L5KdmQXkzRz3y47BMw6";
$apiSecretKey = "test_sk_zXLkKEypNArWmo50nX3lmeaxYG5R";

$encryptedWidgetSecretKey = "Basic " . base64_encode($widgetSecretKey . ":");
$encryptedApiSecretKey = "Basic " . base64_encode($apiSecretKey . ":");

// 공통 응답 헤더
header("Content-Type: application/json");

// 요청 정보 추출
$requestMethod = $_SERVER['REQUEST_METHOD'];
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
$route = '/' . ltrim(str_replace($scriptDir, '', $requestUri), '/');

// ✅ [1] GET 요청이면 Toss 위젯 HTML 페이지 출력
if ($requestMethod === 'GET' && isset($_GET['productId'])) {
    // HTML 렌더링을 위해 Content-Type 변경
    header("Content-Type: text/html; charset=utf-8");

    // HTML 직접 포함 (혹은 다른 PHP 렌더링 로직)
    include __DIR__ . '/public/widget/checkout.php';
    exit;
}

// ✅ [2] POST 요청이면 Toss 결제 API 처리
switch ($route) {
    case '/confirm/widget':
        if ($requestMethod === 'POST') confirmPayment($encryptedWidgetSecretKey);
        break;

    case '/confirm/payment':
        if ($requestMethod === 'POST') confirmPayment($encryptedApiSecretKey);
        break;

    case '/confirm/brandpay':
        if ($requestMethod === 'POST') confirmBrandPay($encryptedApiSecretKey);
        break;

    case '/callback-auth':
        if ($requestMethod === 'GET') getAuthToken($encryptedApiSecretKey);
        break;

    case '/issue-billing-key':
        if ($requestMethod === 'POST') issueBillingKey($encryptedApiSecretKey);
        break;

    case '/confirm-billing':
        if ($requestMethod === 'POST') confirmBilling($encryptedApiSecretKey, []);
        break;

    default:
        http_response_code(404);
        echo json_encode(["error" => "Route not found", "route" => $route]);
        break;
}


// 🔽 아래는 함수들 그대로 유지 🔽

function confirmPayment($authKey) {
    $data = json_decode(file_get_contents("php://input"), true);

    $postData = json_encode([
        'orderId' => $data['orderId'],
        'amount' => $data['amount'],
        'paymentKey' => $data['paymentKey']
    ]);

    $response = sendRequest("https://api.tosspayments.com/v1/payments/confirm", $authKey, $postData);
    echo $response;
}

function confirmBrandPay($authKey) {
    $data = json_decode(file_get_contents("php://input"), true);

    $postData = json_encode([
        'orderId' => $data['orderId'],
        'amount' => $data['amount'],
        'paymentKey' => $data['paymentKey'],
        'customerKey' => $data['customerKey']
    ]);

    $response = sendRequest("https://api.tosspayments.com/v1/brandpay/payments/confirm", $authKey, $postData);
    echo $response;
}

function getAuthToken($authKey) {
    $customerKey = $_GET['customerKey'];
    $code = $_GET['code'];

    $postData = json_encode([
        'grantType' => 'AuthorizationCode',
        'customerKey' => $customerKey,
        'code' => $code
    ]);

    $response = sendRequest("https://api.tosspayments.com/v1/brandpay/authorizations/access-token", $authKey, $postData);
    echo $response;
}

function issueBillingKey($authKey) {
    $data = json_decode(file_get_contents("php://input"), true);

    $postData = json_encode([
        'customerKey' => $data['customerKey'],
        'authKey' => $data['authKey']
    ]);

    $response = sendRequest("https://api.tosspayments.com/v1/billing/authorizations/issue", $authKey, $postData);
    echo $response;
}

function confirmBilling($authKey, $billingKeyMap) {
    $data = json_decode(file_get_contents("php://input"), true);
    $billingKey = $billingKeyMap[$data['customerKey']] ?? null;

    if ($billingKey) {
        $postData = json_encode([
            'customerKey' => $data['customerKey'],
            'amount' => $data['amount'],
            'orderId' => $data['orderId'],
            'orderName' => $data['orderName'],
            'customerEmail' => $data['customerEmail'],
            'customerName' => $data['customerName']
        ]);

        $response = sendRequest("https://api.tosspayments.com/v1/billing/$billingKey", $authKey, $postData);
        echo $response;
    } else {
        http_response_code(404);
        echo json_encode(["error" => "Billing key not found for customerKey"]);
    }
}

function sendRequest($url, $authKey, $postData) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: $authKey",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}
