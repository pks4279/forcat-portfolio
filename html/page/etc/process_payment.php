<?php
// page/etc/process_payment.php

// PHP 오류 보고 설정 (***반드시 파일 맨 위에 위치해야 합니다***)
// display_errors를 Off로 설정하여 웹 페이지에 오류가 출력되지 않도록 합니다.
// error_reporting은 모든 오류를 보고하도록 하여 로그 파일에 기록되도록 합니다.
ini_set('display_errors', 'Off'); // 웹 페이지에 오류가 표시되지 않도록 설정
ini_set('display_startup_errors', 'Off'); // 시작 오류도 표시되지 않도록 설정
error_reporting(E_ALL); // 모든 오류를 보고하도록 설정

// 로그 파일 경로 설정 (선택 사항이지만 강력히 권장)
// 실제 서버에 존재하는 쓰기 가능한 경로로 설정해야 합니다.
// 예: /var/log/apache2/php_errors.log 또는 /path/to/your/project/logs/php_errors.log
ini_set('error_log', '/tmp/php_errors.log'); // 오류 로그 파일 경로 (실제 경로로 변경 필요)
ini_set('log_errors', 'On'); // 오류를 로그 파일에 기록하도록 설정


// 필요한 클래스들을 불러옵니다.
use MongoDB\Client; 

// db_connection.php를 불러와 MongoDB 연결 함수를 사용합니다.
// 이 파일(process_payment.php)은 'etc' 폴더 안에 있고, db_connection.php는 'page' 폴더 안에 있습니다.
require_once '../db_connection.php'; 

// 응답 헤더를 JSON으로 미리 설정합니다.
header('Content-Type: application/json');

// --- 전체 로직을 try-catch로 감싸서 어떤 오류에서도 JSON 응답을 보장합니다 ---
try {
    // 이 파일은 HTTP POST 요청만 처리하도록 설정합니다.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405); // Method Not Allowed
        echo json_encode(['status' => 'failure', 'message' => '허용되지 않는 요청 방식입니다. (GET 요청 대신 POST 요청을 사용해야 합니다.)', 'code' => 'METHOD_NOT_ALLOWED']);
        exit;
    }

    // POST로 전송된 JSON 데이터를 파싱합니다.
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    // JSON 파싱 실패 시 오류 처리
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400); // Bad Request
        echo json_encode(['status' => 'failure', 'message' => '유효하지 않은 JSON 데이터입니다.', 'code' => 'INVALID_JSON']);
        exit;
    }

    // 필수 데이터가 모두 있는지 확인합니다.
    if (
        !isset($data['productId']) ||
        !isset($data['quantity']) ||
        !isset($data['totalAmount']) ||
        !isset($data['productName']) ||
        !isset($data['paymentMethod']) // 결제 수단 필드 추가
    ) {
        http_response_code(400); // Bad Request
        echo json_encode(['status' => 'failure', 'message' => '필수 결제 정보가 누락되었습니다.', 'code' => 'MISSING_DATA']);
        exit;
    }

    $productId = $data['productId'];
    $quantity = (int)($data['quantity'] ?? 1);
    $totalAmount = (int)($data['totalAmount'] ?? 0);
    $productName = $data['productName'];
    $paymentMethod = $data['paymentMethod']; // 결제 수단 (card, toss_pay, kakao_pay)

    // 카드 결제 관련 필드는 'card' 결제 수단일 때만 필요 (process_payment.js에서 시뮬레이션용으로 보냄)
    $cardNumber = $data['cardNumber'] ?? '';
    $expiryDate = $data['expiryDate'] ?? '';
    $cvc = $data['cvc'] ?? '';

    // --- 결제 시뮬레이션: 가변적인 지연 시간 추가 (1.5초 ~ 3.5초) ---
    $random_delay = rand(1500, 3500) / 1000; // 1.5초 ~ 3.5초 사이의 랜덤 지연
    usleep($random_delay * 1000000); 


    $response_status = 'failure';
    $response_message = "결제에 실패했습니다. (상품: " . htmlspecialchars($productName) . ")";
    $response_code = 'GENERIC_DECLINE';
    $response_reason = '결제 거절';


    // --- 결제 수단별 시뮬레이션 로직 ---
    if ($paymentMethod === 'card') {
        // 카드 결제 로직 (process_payment.js에서 전달받은 가상의 카드 정보로 시뮬레이션)
        $cardNumber_clean = str_replace(['-', ' '], '', $cardNumber);

        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiryDate)) {
            $response_code = 'INVALID_EXPIRY_DATE_FORMAT';
            $response_reason = '유효 기간 형식 오류';
            $response_message = "결제에 실패했습니다. 유효 기간 형식이 올바르지 않습니다 (MM/YY). (상품: " . htmlspecialchars($productName) . ")";
        } 
        elseif (strlen(preg_replace('/\D/', '', $cvc)) !== 3) {
            $response_code = 'INVALID_CVC_LENGTH';
            $response_reason = 'CVC 길이 오류';
            $response_message = "결제에 실패했습니다. CVC는 3자리 숫자여야 합니다. (상품: " . htmlspecialchars($productName) . ")";
        }
        elseif ($cardNumber_clean === '2222') {
            $response_code = 'INSUFFICIENT_FUNDS';
            $response_reason = '잔액 부족';
            $response_message = "결제에 실패했습니다. 잔액이 부족합니다. (상품: " . htmlspecialchars($productName) . ")";
        } 
        elseif ($cardNumber_clean === '3333') {
            $response_code = 'CARD_EXPIRED';
            $response_reason = '카드 유효 기간 만료';
            $response_message = "결제에 실패했습니다. 카드 유효 기간이 만료되었습니다. (상품: " . htmlspecialchars($productName) . ")";
        }
        elseif ($cardNumber_clean === '4444') {
            $response_code = 'CARD_DECLINED_ISSUER';
            $response_reason = '카드사 거절';
            $response_message = "결제에 실패했습니다. 카드사에서 결제를 거절했습니다. (상품: " . htmlspecialchars($productName) . ")";
        }
        elseif ($cardNumber_clean === '9999') {
            $response_code = 'INVALID_CARD';
            $response_reason = '유효하지 않은 카드';
            $response_message = "결제에 실패했습니다. 유효하지 않은 카드입니다. (상품: " . htmlspecialchars($productName) . ")";
        }
        // 카드 결제 성공 시뮬레이션 (다른 오류가 없으면 성공)
        else { 
            $response_status = 'success';
            $response_message = htmlspecialchars($productName) . " 상품 " . htmlspecialchars($quantity) . "개, 총 " . number_format($totalAmount) . "원이 카드 결제로 승인되었습니다.";
            $response_code = 'PAYMENT_SUCCESS';
            $response_reason = '카드 결제 성공';
            
            // 성공 시 가상 재고 감소 로직
            try {
                $client = getMongoClient();
                $collection = $client->selectCollection('shop', 'products');
                $update_result = $collection->update_one(
                    ['productId' => (int)$productId],
                    ['$inc' => ['stock_quantity' => -1]]
                );

                if ($update_result->getModifiedCount() > 0) {
                    $response_message .= " 재고가 1개 감소했습니다.";
                } else {
                    $response_message .= " (재고 감소에 실패했거나 해당 상품을 찾을 수 없습니다.)";
                    error_log("Failed to decrement stock or product not found for productId: " . $productId);
                }
            } catch (Exception $e) {
                error_log("MongoDB stock update error: " . $e->getMessage());
                $response_message .= " (재고 업데이트 중 오류 발생)";
            }
        }
    } else { // 간편결제 (toss_pay, kakao_pay) 시뮬레이션
        // 간편결제는 카드 번호 입력 없이 바로 성공/실패를 결정 (여기서는 항상 성공으로 시뮬레이션)
        // simulate_gateway.php를 거쳐오지 않고 직접 호출되면 여기서 성공/실패가 결정됨
        // 여기서는 기본적으로 성공으로 가정하고, 필요하다면 랜덤 실패 로직을 추가할 수 있습니다.
        $response_status = 'success';
        $response_message = htmlspecialchars($productName) . " 상품 " . htmlspecialchars($quantity) . "개, 총 " . number_format($totalAmount) . "원이 {$paymentMethod}로 결제 승인되었습니다.";
        $response_code = 'EASY_PAY_SUCCESS';
        $response_reason = '간편결제 성공';

        // 성공 시 가상 재고 감소 로직
        try {
            $client = getMongoClient();
            $collection = $client->selectCollection('shop', 'products');
            $update_result = $collection->update_one(
                ['productId' => (int)$productId],
                ['$inc' => ['stock_quantity' => -1]]
            );
            if ($update_result->getModifiedCount() > 0) {
                $response_message .= " 재고가 1개 감소했습니다.";
            } else {
                $response_message .= " (재고 감소에 실패했거나 상품을 찾을 수 없습니다.)";
                error_log("Failed to decrement stock or product not found for productId: " . $productId);
            }
        } catch (Exception $e) {
            error_log("MongoDB stock update error: " . $e->getMessage());
            $response_message .= " (재고 업데이트 중 오류 발생)";
        }
    }

    // 최종 응답 생성 및 출력
    echo json_encode([
        'status' => $response_status,
        'message' => $response_message,
        'orderId' => uniqid('order_'), // 임시 주문 ID
        'paymentKey' => uniqid('toss_'), // 임시 결제 키
        'amount' => (int)$totalAmount,
        'code' => $response_code,
        'reason' => $response_reason
    ]);

} catch (Exception $e) {
    // 모든 예상치 못한 PHP 오류를 여기서 캐치하여 JSON 형식으로 응답합니다.
    http_response_code(500); // Internal Server Error
    error_log("process_payment.php fatal error: " . $e->getMessage()); // 에러 로그에 자세히 기록
    echo json_encode(['status' => 'failure', 'message' => '결제 서버 내부 오류가 발생했습니다. 잠시 후 다시 시도해주세요.', 'code' => 'INTERNAL_SERVER_ERROR']);
}

// 스크립트 종료
exit;
?>
