<?php
// page/etc/shopping.php

// db_connection.php는 현재 파일(etc)에서 한 단계 위(page)에 있습니다.
require_once __DIR__ . '/db_connection.php'; 

// vendor/autoload.php는 현재 파일(etc)에서 세 단계 위(etc -> page -> my_cat_encyclopedia -> vendor)에 있습니다.
require_once __DIR__ . '/../../vendor/autoload.php'; 

use MongoDB\Client;
// ObjectId는 더 이상 _id 추출에 사용되지 않으므로 제거합니다.
// use MongoDB\BSON\ObjectId; 

include '../../common/header.php'; 

// PHP 오류 보고 설정 (디버깅용, 운영 환경에서는 Off)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$productsFromDb = [];
$jsonProducts = '[]'; // 기본값으로 빈 JSON 배열 설정

try {
    $mongoClient = getMongoClient();
    // 데이터베이스와 컬렉션 이름: 'shop', 'products'
    $collection = $mongoClient->selectCollection('shop', 'products'); 

    // 모든 상품 문서 가져오기
    $cursor = $collection->find([]);

    foreach ($cursor as $doc) {
        $productData = [
            // *** 중요한 변경 사항: _id 대신 MongoDB의 'productId' 필드를 'id'로 사용합니다. ***
            // productId 필드가 없거나 null일 경우, _id를 사용하고, 그것도 없다면 고유 ID를 생성합니다.
            'id' => htmlspecialchars($doc['productId'] ?? (string)($doc['_id'] ?? uniqid())), 
            'name' => htmlspecialchars($doc['productName'] ?? '이름 없음'), // productName 필드 사용
            'category' => htmlspecialchars($doc['category'] ?? '기타'),
            'price' => (int)($doc['price'] ?? 0),
            'image' => htmlspecialchars($doc['imageUrl'] ?? 'https://placehold.co/400x400/CCCCCC/333333?text=이미지없음'), // imageUrl 필드 사용
            'purchase_url' => htmlspecialchars($doc['purchase_url'] ?? '#') // purchase_url 필드 사용
        ];
        $productsFromDb[] = $productData;
    }
    $jsonProducts = json_encode($productsFromDb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    error_log("MongoDB에서 상품 데이터 로드 실패: " . $e->getMessage());
    $jsonProducts = json_encode(['error' => 'Failed to load products', 'message' => $e->getMessage()]);
}
?>

<link rel="stylesheet" href="/static/css/common.css">
<link rel="stylesheet" href="/static/css/shopping.css">

<main class="main">
    <div class="page-header">
        <h1>Forcat 쇼핑 🛍️</h1>
        <p>우리 냥이를 위한 최고의 상품만 모았어요</p>
    </div>

    <div class="search-filter-section">
        <input type="search" id="searchInput" placeholder="상품 이름을 검색해보세요...">
        <div class="filter-buttons" id="filterButtons">
            <button class="filter-btn active" data-category="all">전체</button>
            <button class="filter-btn" data-category="사료/간식">사료/간식</button>
            <button class="filter-btn" data-category="장난감">장난감</button>
            <button class="filter-btn" data-category="모래/화장실">모래/화장실</button>
            <button class="filter-btn" data-category="건강/관리">건강/관리</button>
        </div>
    </div>

    <div class="product-grid" id="productGrid">
        <!-- 상품 카드가 여기에 동적으로 추가됩니다 -->
    </div>
    <div id="paginationControls" class="pagination">
    </div>
</main>

<script id="product-data" type="application/json">
<?php echo $jsonProducts; ?>
</script>

<script src="/static/js/shopping.js"></script>

<?php
include '../../common/footer.php'; 
?>
