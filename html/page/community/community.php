<?php
// page/community/community.php
error_log("🧪 COOKIE 검사: " . json_encode($_COOKIE));
include '../../common/header.php';

// JWT 쿠키로 로그인 여부 판단
$logged_in = false;
$user_nickname = "";

// 쿠키에 access_token 이 있는지 확인
if (isset($_COOKIE['access_token'])) {
    $jwt = $_COOKIE['access_token'];
    error_log("📦 JWT from cookie: $jwt");

    $ch = curl_init("https://forcat.cloud/api/me"); // ✅ 프록시 경로 사용(혹은 상대경로 'http://localhost/api/me'도 가능, 환경에 맞춰)
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Cookie: ' . ($_SERVER['HTTP_COOKIE'] ?? ''), // ✅ 브라우저가 보낸 쿠키를 그대로
        ],
        CURLOPT_TIMEOUT => 5,
    ]);
    $meResponse = curl_exec($ch);
    $meCode     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if (curl_errno($ch)) {
        error_log("❌ /api/me CURL ERROR: " . curl_error($ch));
    } else {

        error_log("✅ /api/me RESPONSE ($meCode): " . $meResponse);
    }

    curl_close($ch);

    if ($meCode === 200) {
        $me = json_decode($meResponse, true);
        $logged_in     = $me['logged_in'] ?? false;
        $user_nickname = $me['nickname']  ?? '';
    }
}

// 📌 페이징 처리
$page  = intval($_GET['page'] ?? 1);
$limit = 20;

$listUrl = "https://forcat.cloud/api/community/?page={$page}&limit={$limit}";
$ch = curl_init($listUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Cookie: ' . ($_SERVER['HTTP_COOKIE'] ?? ''), // ✅ 동일
    ],
    CURLOPT_TIMEOUT => 5,
]);
$response  = curl_exec($ch);
$listCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$json  = json_decode($response, true);
$data  = $json ?? [];
$posts = ($listCode === 200 && isset($json['posts'])) ? $json['posts'] : [];
if ($listCode !== 200) {
    error_log("❌ 게시글 목록 실패: HTTP {$listCode} body=" . substr($response ?? '', 0, 200));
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
                <a href="/page/auth/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="write-btn">✏️ 게시물 작성</a>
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
                    <tr><td colspan="6" class="text-center">게시글이 없습니다. 😿</td></tr>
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

