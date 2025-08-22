<?php
// /var/www/html/page/community.php
error_log("🧪 COOKIE 검사: " . json_encode($_COOKIE));
include '../../common/header.php';

// JWT 쿠키로 로그인 여부 판단
$logged_in = false;
$user_nickname = "";

// 쿠키에 access_token 이 있는지 확인
if (isset($_COOKIE['access_token'])) {
    $jwt = $_COOKIE['access_token'];
    error_log("📦 JWT from cookie: $jwt");

    $ch = curl_init("http://forcat-backend:5000/api/me"); // or http://forcat-backend:5000 if Docker

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIE, "access_token=$jwt");  // 핵심 수정!

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        error_log("❌ CURL ERROR: " . curl_error($ch));
    } else {
        error_log("✅ CURL RESPONSE ($http_code): " . $response);
    }

    curl_close($ch);

    if ($http_code === 200) {
        $data = json_decode($response, true);
        $logged_in = $data["logged_in"] ?? false;
        $user_nickname = $data["nickname"] ?? "";
    }
}

// 📌 페이징 처리
$page = $_GET['page'] ?? 1;
$limit = 20;

$apiUrl = "http://forcat-backend:5000/api/community/?page=$page&limit=$limit";
$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$json = json_decode($response, true);
$posts = [];
$data = $json ?? [];

if ($http_code === 200 && isset($json['posts'])) {
    $posts = $json['posts'];
} else {
    error_log("❌ 게시글 목록 불러오기 실패: $http_code");
}

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>커뮤니티 - Forcat</title>
    <link rel="stylesheet" href="/static/css/community.css">
</head>
<body>
<main class="main">
    <div class="page-header"><h1>ForCat 커뮤니티 💬</h1></div>
    <div class="board-container">
        <div class="board-controls">
            <div class="filter-buttons" id="filterButtons">
                <button class="filter-btn active" data-category="all">전체</button>
                <button class="filter-btn" data-category="자유">자유</button>
                <button class="filter-btn" data-category="질문">질문</button>
                <button class="filter-btn" data-category="자랑">자랑</button>
            </div>
            <?php if ($logged_in): ?>
                <a href="/page/community/create_post.php" class="write-btn">✏️ 게시물 작성</a>
            <?php else: ?>
                <a href="/page/auth/login.php" class="write-btn" onclick="alert('로그인이 필요합니다.')">✏️ 게시물 작성</a>
            <?php endif; ?>
        </div>

        <table class="post-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 10%;">조회수</th>
                    <th class="text-center" style="width: 15%;">카테고리</th>
                    <th>제목</th>
                    <th class="text-center" style="width: 15%;">글쓴이</th>
                    <th class="text-center" style="width: 15%;">작성일</th>
                    <th class="text-center" style="width: 3%;">❤️</th>
                </tr>
            </thead>
            <tbody id="postList">
                <?php if (!empty($posts)): ?>
                    <?php foreach ($posts as $post): ?>
                    <tr data-category="<?= htmlspecialchars($post['category'] ?? '') ?>">
                        <td class="text-center"><?= htmlspecialchars($post['view_count'] ?? '') ?></td>
                        <td class="text-center">[<?= htmlspecialchars($post['category'] ?? '') ?>]</td>
                        <td class="post-title">
                            <a href="/page/community/post-view.php?post_id=<?= urlencode($post['id'] ?? '') ?>">
                                <?= htmlspecialchars($post['title'] ?? '') ?>
                                <?php if (isset($post['comment_count']) && $post['comment_count'] > 0): ?>
                                    (<?= $post['comment_count'] ?>)
                                <?php endif; ?>
                            </a>
                        </td>
                        <td class="text-center"><?= htmlspecialchars($post['author'] ?? '익명') ?></td>
                        <td class="text-center">
                            <?php 
                                try {
                                    $dt = new DateTime($post['created_at'] ?? '');
                                    echo $dt->format("Y-m-d H:i");
                                } catch (Exception $e) {
                                    echo "-";
                                }
                            ?>
                        </td>
                        <td class="text-center"><?= $post['like_count'] ?? 0 ?></td>  <!-- ✅ 좋아요 수 -->
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center">게시글이 없습니다. 😿</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <!-- 📌 페이지네이션 버튼 -->
    <div class="pagination" style="text-align:center; margin-top: 20px; display:flex; justify-content:center; gap:6px;">
        <?php
            $currentPage = intval($_GET['page'] ?? 1);
            $totalPages = $data['total_pages'] ?? 1;

            // 이전 버튼
            if ($currentPage > 1) {
                echo "<a href='?page=1' class='page-btn'>처음</a>";
            }
            if ($currentPage > 1) {
                echo "<a href='?page=" . ($currentPage - 1) . "' class='page-btn'>이전</a>";
            }

            // 숫자 페이지
            for ($i = 1; $i <= $totalPages; $i++) {
                $class = ($i == $currentPage) ? "page-btn active" : "page-btn";
                echo "<a href='?page=$i' class='$class'>$i</a>";
            }

            // 다음 버튼
            if ($currentPage < $totalPages) {
                echo "<a href='?page=" . ($currentPage + 1) . "' class='page-btn'>다음</a>";
            }
        ?>
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const buttons = document.querySelectorAll('.filter-btn');
    const rows = document.querySelectorAll('#postList tr');

    buttons.forEach(btn => {
        btn.addEventListener("click", () => {
            document.querySelector('.filter-btn.active').classList.remove('active');
            btn.classList.add('active');
            const cat = btn.dataset.category;

            rows.forEach(row => {
                const category = row.dataset.category;
                row.style.display = (cat === 'all' || category === cat) ? '' : 'none';
            });
        });
    });
});
</script>

<?php include '../../common/footer.php'; ?>
</body>
</html>

