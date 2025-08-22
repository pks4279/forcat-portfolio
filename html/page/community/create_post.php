<!-- 📄 /page/community/create_post.php -->

<?php
// ✅ JWT 로그인 검증
if (!isset($_COOKIE['access_token'])) {
    echo "<script>alert('로그인이 필요합니다.'); location.href='/page/auth/login.php';</script>";
    exit;
}

$token = $_COOKIE['access_token'];
$ch = curl_init("https://forcat.cloud/api/me");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, "access_token=$token");
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpcode !== 200) {
    echo "<script>alert('로그인이 필요합니다.'); location.href='/page/auth/login.php';</script>";
    exit;
}

$data = json_decode($response, true);
$user_nickname = $data['nickname'] ?? '';

$cancel_url = "/page/community/community.php";
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>글쓰기 - Forcat 커뮤니티</title>
    <link rel="stylesheet" href="/static/css/community.css">
</head>
<body>
    <?php include($_SERVER['DOCUMENT_ROOT'] . '/common/header.php'); ?>

    <main class="main">
        <div class="page-header">
            <h1>✏️ 커뮤니티 글쓰기</h1>
        </div>

        <div class="post-form-container">
            <form id="postForm" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="category">카테고리</label>
                    <select name="category" id="category" required>
                        <option value="">-- 선택하세요 --</option>
                        <option value="자유">자유</option>
                        <option value="질문">질문</option>
                        <option value="자랑">자랑</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="title">제목</label>
                    <input type="text" name="title" id="title" required placeholder="제목을 입력해주세요">
                </div>

                <div class="form-group">
                    <label for="content">내용</label>
                    <textarea name="content" id="content" rows="10" required placeholder="내용을 입력해주세요"></textarea>
                </div>

                <div class="form-group">
                    <label for="image">이미지 첨부</label>
                    <input type="file" name="image" id="image" accept="image/*">
                    <img id="previewImage" alt="미리보기"
                        style="max-width: 200px; margin-top: 10px; display: none; border: 1px solid #ccc; padding: 4px;">
                </div>

                <div class="form-buttons">
                    <button type="submit" class="write-btn">작성 완료</button>
                    <a href="<?= $cancel_url ?>" class="write-btn cancel">취소</a>
                </div>
            </form>
        </div>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const fileInput = document.getElementById("image");
        const preview = document.getElementById("previewImage");

        fileInput.addEventListener("change", function () {
            const file = fileInput.files[0];
            if (file && file.type.startsWith("image/")) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.style.display = "block";
                };
                reader.readAsDataURL(file);
            } else {
                preview.src = "#";
                preview.style.display = "none";
            }
        });

        // ✅ 게시글 작성 요청
        document.getElementById("postForm").addEventListener("submit", async function (e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);

            try {
                const res = await fetch("https://forcat.cloud/api/community/create", {
                    method: "POST",
                    credentials: "include",
                    body: formData
                });

                const result = await res.json();
                if (res.ok) {
                    alert("게시글이 작성되었습니다!");
                    location.href = "/page/community/community.php";
                } else {
                    alert(result.error || "게시글 작성 실패");
                }
            } catch (err) {
                console.error("요청 실패:", err);
                alert("요청 중 오류 발생");
            }
        });
    });
    </script>
</body>
</html>
