<?php
// page/etc/checkout.php

// use 선언은 다른 코드보다 먼저 와야 합니다.
use MongoDB\Client;

// 공통 헤더 파일 포함 (my_cat_encyclopedia/common/header.php)
include '../../common/header.php'; 
// MongoDB 연결 파일 포함 (my_cat_encyclopedia/page/db_connection.php)
require_once 'db_connection.php'; 

// PHP 오류 보고 설정 (디버깅용, 운영 환경에서는 'Off'로 설정하세요)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$product = null;
$display_product = null; // HTML 렌더링에 사용할 매핑된 상품 데이터
$error_message = '';

// GET 파라미터에서 상품 ID와 수량 가져오기
$product_id_str = $_GET['id'] ?? null; // URL에서 받은 ID는 문자열

// 수량 (기본값 1개)
$quantity = $_GET['qty'] ?? 1; 

// payment_widget_sim.js로부터 전달되는 최종 결제 결과 처리
$final_payment_status = $_GET['status'] ?? null;
$final_payment_message = $_GET['message'] ?? null;
$final_payment_code = $_GET['code'] ?? null;
$final_payment_amount = $_GET['amount'] ?? null;
$final_payment_product_name = $_GET['productName'] ?? null;
$final_payment_method = $_GET['paymentMethod'] ?? null;


if (!$product_id_str) {
    $error_message = "결제할 상품 ID가 없습니다.";
} else {
    try {
        $client = getMongoClient(); // db_connection.php의 함수 호출
        $collection = $client->selectCollection('shop', 'products'); // 'shop' 데이터베이스의 'products' 컬렉션 사용
        
        // MongoDB의 'productId' 필드가 숫자로 저장되어 있으므로,
        // URL에서 받은 문자열 ID를 정수로 캐스팅하여 쿼리합니다.
        $product_id_int = (int)$product_id_str; // 문자열을 정수로 캐스팅

        $product = $collection->findOne(['productId' => $product_id_int]);

        if (!$product) {
            $error_message = "해당 상품을 찾을 수 없습니다. (ID: " . htmlspecialchars($product_id_str) . ")";
        } else {
            // MongoDB에서 가져온 데이터를 HTML 렌더링에 사용할 이름으로 매핑합니다.
            // (shopping.js에서 product.image, product.name을 사용하는 것에 맞춥니다.)
            $display_product = [
                'id'          => htmlspecialchars($product['productId'] ?? $product_id_str), 
                'name'        => htmlspecialchars($product['productName'] ?? '이름 없음'),
                'image'       => htmlspecialchars($product['imageUrl'] ?? 'https://placehold.co/100x100/CCCCCC/333333?text=상품이미지'),
                'price'       => (int)($product['price'] ?? 0),
                'category'    => htmlspecialchars($product['category'] ?? '기타'),
                'stock_quantity' => (int)($product['stock_quantity'] ?? 10),
                'purchase_url' => htmlspecialchars($product['purchase_url'] ?? '#'),
                'original_product_name' => htmlspecialchars($product['productName'] ?? '알 수 없는 상품')
            ];
        }
    } catch (Exception | MongoDB\Driver\Exception\Exception $e) { 
        $error_message = "데이터베이스 오류: " . htmlspecialchars($e->getMessage());
        error_log("Checkout page DB error: " . $e->getMessage()); 
    }
}

// PHP에서 최종 결제 결과가 있다면 받아옵니다 (process_payment.php로부터 리다이렉트 시)
$payment_result_json = 'null';
if ($final_payment_status) {
    $payment_result_data = [
        'status' => $final_payment_status,
        'message' => $final_payment_message,
        'code' => $final_payment_code,
        'amount' => (int)$final_payment_amount,
        'productName' => $final_payment_product_name,
        'paymentMethod' => $final_payment_method,
    ];
    $payment_result_json = json_encode($payment_result_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

?>

<!-- 디버깅을 위한 PHP 변수 출력 (개발자 도구 콘솔에서 확인) -->
<script>
    console.log("PHP에서 전달받은 상품 ID (문자열): ", "<?php echo htmlspecialchars($product_id_str); ?>");
    console.log("PHP에서 MongoDB 쿼리에 사용될 상품 ID (정수): ", <?php echo (int)$product_id_str; ?>); 
    console.log("PHP에서 MongoDB 쿼리 결과 ($product):", <?php echo json_encode($product, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>);
    console.log("PHP에서 렌더링에 사용할 $display_product:", <?php echo json_encode($display_product, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>);
</script>

<!-- CSS 파일 연결 -->
<link rel="stylesheet" href="/static/css/common.css">
<link rel="stylesheet" href="/static/css/checkout.css">

<main class="main">
    <div class="checkout-container">
        <?php if ($error_message): ?>
            <div class="error-message">
                <h2>오류 발생 😿</h2>
                <p><?php echo $error_message; ?></p>
                <a href="/page/etc/shopping.php" class="back-link">쇼핑 페이지로 돌아가기</a>
            </div>
        <?php elseif ($display_product): ?>
            <!-- 결제 요약 정보 표시 -->
            <h1>주문/결제</h1>
            <div class="order-summary">
                <h2>주문 상품</h2>
                <div class="product-item-summary">
                    <img src="<?php echo $display_product['image']; ?>" alt="<?php echo $display_product['name']; ?>" class="product-image">
                    <div class="product-details">
                        <h3><?php echo $display_product['name']; ?></h3>
                        <p class="price"><?php echo number_format($display_product['price']); ?>원</p>
                        <p class="quantity">수량: <?php echo htmlspecialchars($quantity); ?>개</p>
                    </div>
                </div>
            </div>

            <div class="payment-details">
                <h2>결제 정보</h2>
                <p>상품 금액: <span class="amount"><?php echo number_format($display_product['price'] * $quantity); ?>원</span></p>
                <p>배송비: <span class="amount">0원</span></p>
                <p class="total-amount">총 결제 금액: <span class="amount final-amount"><?php echo number_format($display_product['price'] * $quantity); ?>원</span></p>
            </div>

            <!-- 결제하기 버튼 - 이 버튼을 누르면 새 창이 뜹니다. -->
            <div class="btn-wrapper w-100">
                <button id="openPaymentWidgetButton" class="btn-pay w-100">결제하기</button>
            </div>

            <!-- 결제 결과 메시지 -->
            <div id="paymentMessage" class="payment-message"></div>

            <!-- JS로 넘길 상품 정보 및 결제 결과 정보 -->
            <script id="product-data" type="application/json">
                <?php echo json_encode($display_product, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
            </script>
            <script id="payment-result-data" type="application/json">
                <?php echo $payment_result_json; ?>
            </script>
        <?php endif; ?>
    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const openPaymentWidgetButton = document.getElementById('openPaymentWidgetButton');
        const productDataScript = document.getElementById('product-data');

        let displayProduct = null;
        if (productDataScript) {
            try {
                displayProduct = JSON.parse(productDataScript.textContent);
            } catch (e) {
                console.error("상품 데이터 파싱 오류:", e);
            }
        }

        if (openPaymentWidgetButton && displayProduct) {
            openPaymentWidgetButton.addEventListener('click', () => {
                const params = new URLSearchParams({
                    productId: displayProduct.id,
                    productName: displayProduct.original_product_name,
                    totalAmount: displayProduct.price * <?php echo htmlspecialchars($quantity); ?>,
                    quantity: <?php echo htmlspecialchars($quantity); ?>
                });
                const widgetUrl = `/page/etc/php-javascript/index.php?${params.toString()}`;
                window.open(widgetUrl, 'tossPaymentPopup', 'width=540,height=700,top=100,left=100');
            });
        }
    });
</script>