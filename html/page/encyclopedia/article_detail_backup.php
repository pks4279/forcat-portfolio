<?php
require_once __DIR__ . '/db_connection.php'; // MongoDB 연결 함수
require_once __DIR__ . '/../../vendor/autoload.php';

use MongoDB\BSON\ObjectId;

include '../../common/header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("잘못된 접근입니다. 아티클 ID가 필요합니다.");
}

$id = $_GET['id'];

try {
    $client = getMongoClient();
    $collection = $client->selectCollection('catdb', 'catnews_net');

    $objectId = new ObjectId($id);
    $doc = $collection->findOne(['_id' => $objectId]);

    if (!$doc) {
        die("해당 아티클을 찾을 수 없습니다.");
    }

    $doc['_id'] = (string)$doc['_id'];

    // images 배열 처리
    $images = [];
    if (isset($doc['images'])) {
        if (is_array($doc['images']) || $doc['images'] instanceof MongoDB\Model\BSONArray) {
            $images = (array)$doc['images'];
        } elseif (is_string($doc['images'])) {
            $images = json_decode($doc['images'], true) ?: [];
        }
    }

    // text는 그대로 둠 (HTML 아님)
    $text = isset($doc['text']) ? $doc['text'] : '';

    $articleData = [
        'id' => $doc['_id'],
        'title' => isset($doc['title']) ? htmlspecialchars($doc['title']) : '제목 없음',
        'category' => isset($doc['category']) ? htmlspecialchars($doc['category']) : '기타',
        'summary' => isset($doc['summary']) ? htmlspecialchars($doc['summary']) : '',
        'text' => $text,
        'images' => $images,
        'content' => isset($doc['content']) ? $doc['content'] : '',
        'author' => isset($doc['author']) ? htmlspecialchars($doc['author']) : '작성자 없음',
        'date' => isset($doc['date']) ? htmlspecialchars($doc['date']) : '',
    ];

    $jsonArticle = json_encode($articleData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    die("오류 발생: " . htmlspecialchars($e->getMessage()));
}
?>

<link rel="stylesheet" href="/static/css/article-detail.css">

<main class="main">
    <div class="article-container">
        <div class="article-header">
            <span id="articleCategory" class="article-category-badge"></span>
            <h1 id="articleTitle"></h1>
            <p class="article-meta" id="articleMeta"></p>
        </div>

        <!-- 텍스트 필드 출력 영역 (이미지 위에) -->
        <div id="articleText" class="article-text" style="white-space: pre-wrap;"></div>

        <!-- 이미지 여러 개가 들어갈 영역 -->
        <div id="articleImages" class="article-images-container"></div>

        <div class="article-body" id="articleContent"></div>

        <div class="page-nav">
            <a href="encyclopedia.php" class="back-to-list-btn">목록으로 돌아가기</a>
        </div>
    </div>
</main>

<script id="article-data" type="application/json">
<?= $jsonArticle ?>
</script>

<script src="/static/js/article-detail.js"></script>

<?php include '../../common/footer.php'; ?>