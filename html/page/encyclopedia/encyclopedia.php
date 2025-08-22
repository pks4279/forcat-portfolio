<?php
// page/encyclopedia/encyclopedia.php

require_once __DIR__ . '/db_connection.php'; // MongoDB 연결 파일 포함.
require_once __DIR__ . '/../../vendor/autoload.php'; // Composer autoload 파일.

use MongoDB\Client;

$mongoClient = getMongoClient();
$collection = $mongoClient->selectCollection('catdb', 'catnews_net');

// --- 페이지네이션 파라미터 ---
$articlesPerPage = 12; // 한 페이지에 표시할 아티클 수
// GET 파라미터에서 현재 페이지와 카테고리, 검색어를 가져옴
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$searchQuery = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) ? htmlspecialchars($_GET['category']) : 'all';

if ($currentPage < 1) {
    $currentPage = 1;
}

$skip = ($currentPage - 1) * $articlesPerPage;

// MongoDB 쿼리 조건 설정
$filter = [];
if ($categoryFilter !== 'all') {
    $filter['category'] = $categoryFilter;
}
if (!empty($searchQuery)) {
    // 제목 또는 요약에 검색어가 포함된 경우 (정규식 사용)
    $filter['$or'] = [
        ['title' => new MongoDB\BSON\Regex($searchQuery, 'i')], // 'i'는 대소문자 구분 없음
        ['summary' => new MongoDB\BSON\Regex($searchQuery, 'i')]
    ];
}


// 조건에 맞는 전체 아티클 수 계산 (페이지네이션 및 필터링/검색 반영)
$totalArticles = $collection->countDocuments($filter);
$totalPages = ceil($totalArticles / $articlesPerPage);

// --- MongoDB 쿼리 실행 ---
$options = [
    'projection' => [
        'title' => 1,
        'category' => 1,
        'summary' => 1,
        'images' => 1
    ],
    'skip' => $skip,
    'limit' => $articlesPerPage
];
$cursor = $collection->find($filter, $options); // 필터를 쿼리에 적용

$articlesFromDb = [];
foreach ($cursor as $doc) {
    $doc['_id'] = (string)$doc['_id'];
    $images = [];
    if (isset($doc['images'])) {
        if (is_array($doc['images']) || $doc['images'] instanceof MongoDB\Model\BSONArray) {
            $images = (array)$doc['images'];
        } else if (is_string($doc['images'])) {
            $images = json_decode($doc['images'], true) ?: [];
        }
    }

    $firstImage = !empty($images) ? htmlspecialchars($images[0]) : 'https://placehold.co/600x400/CCCCCC/333333?text=이미지없음';
    $title = isset($doc['title']) && $doc['title'] !== null ? htmlspecialchars($doc['title']) : '제목 없음';
    $category = isset($doc['category']) && $doc['category'] !== null ? htmlspecialchars($doc['category']) : '기타';
    $summary = isset($doc['summary']) && $doc['summary'] !== null ? htmlspecialchars($doc['summary']) : '요약 정보가 없습니다.';

    $articlesFromDb[] = [
        'id' => $doc['_id'],
        'title' => $title,
        'category' => $category,
        'summary' => $summary,
        'image' => $firstImage
    ];
}

// **AJAX 요청인 경우 JSON 응답만 반환**
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode([
        'articles' => $articlesFromDb,
        'currentPage' => $currentPage,
        'totalPages' => $totalPages,
        'totalArticles' => $totalArticles
    ]);
    exit; // AJAX 요청인 경우 여기서 스크립트 종료
}

// **일반 페이지 로드인 경우 HTML 렌더링 계속**
include '../../common/header.php';
?>

<link rel="stylesheet" href="/static/css/encyclopedia.css">

<main class="main">
    <div class="page-header">
        <h1>고양이 백과 📚</h1>
        <p>고양이에 대한 모든 것을 알아보세요</p>
    </div>

    <div class="search-filter-section">
        <input type="search" id="searchInput" placeholder="고양이 품종, 건강 정보 등 검색..." value="<?php echo $searchQuery; ?>">
        <div class="filter-buttons" id="filterButtons">
            <button class="filter-btn <?php echo ($categoryFilter === 'all' ? 'active' : ''); ?>" data-category="all">전체</button>
            <button class="filter-btn <?php echo ($categoryFilter === '품종' ? 'active' : ''); ?>" data-category="품종">품종</button>
            <button class="filter-btn <?php echo ($categoryFilter === '건강' ? 'active' : ''); ?>" data-category="건강">건강</button>
            <button class="filter-btn <?php echo ($categoryFilter === '행동' ? 'active' : ''); ?>" data-category="행동">행동</button>
            <button class="filter-btn <?php echo ($categoryFilter === '관리' ? 'active' : ''); ?>" data-category="관리">관리</button>
        </div>
    </div>

    <div class="article-grid" id="articleGrid"></div>

    <div class="pagination" id="paginationControls">
        </div>
</main>

<script id="initial-article-data" type="application/json">
<?php
// 초기 로드 시 PHP에서 모든 관련 정보를 JSON으로 인코딩하여 전달
echo json_encode([
    'articles' => $articlesFromDb,
    'currentPage' => $currentPage,
    'totalPages' => $totalPages,
    'totalArticles' => $totalArticles,
    'initialSearchQuery' => $searchQuery, // 초기 검색어 전달
    'initialCategoryFilter' => $categoryFilter // 초기 카테고리 필터 전달
]);
?>
</script>

<script src="/static/js/encyclopedia.js"></script>

<?php
include '../../common/footer.php';
?>