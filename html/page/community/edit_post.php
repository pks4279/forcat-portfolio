<?php
// 📄 /page/community/edit-post.php
$postId = $_GET['post_id'] ?? null;
if (!$postId || !is_numeric($postId)) {
    echo "<script>alert('잘못된 접근입니다.'); location.href='/page/community/community.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>게시글 수정 - ForCat</title>
    <link rel="stylesheet" href="/static/css/post.css">
</head>
<body>
<?php include($_SERVER['DOCUMENT_ROOT'] . '/common/header.php'); ?>

<main class="main">
    <div class="form-container">
        <h1>✏️ 게시글 수정</h1>
        <form id="editForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">제목</label>
                <input type="text" name="title" id="title" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="content">내용</label>
                <textarea name="content" id="content" class="form-control" rows="8" required></textarea>
            </div>

            <!-- 현재 이미지 & 미리보기 -->
            <div class="form-group" style="display: flex; justify-content: space-between; gap: 30px;">
                <div style="flex: 1;">
                    <label style="font-weight: bold;">현재 이미지</label><br>
                    <img id="currentImage" src="" alt="현재 이미지"
                         style="max-width: 200px; border: 1px solid #ccc; padding: 4px; margin-top: 5px;">
                </div>

                <div style="flex: 1;">
                    <label style="font-weight: bold;">미리보기</label><br>
                    <img id="previewImage" alt="미리보기"
                         style="max-width: 200px; height: auto; display: none; margin-top: 5px; border: 1px solid red; padding: 4px;">
                </div>
            </div>

            <div class="form-group">
                <label for="image">이미지 추가&변경</label>
                <input type="file" name="image" id="image" class="form-control" accept="image/*">
            </div>

            <div class="form-group text-right">
                <button type="submit" class="btn btn-warning">수정 완료</button>
                <a href="/page/community/post-view.php?post_id=<?= $postId ?>" class="btn btn-secondary">취소</a>
            </div>
        </form>
    </div>
</main>

<script>
const postId = <?= $postId ?>;
const backendUrl = "https://forcat.cloud";

// ✅ 게시글 데이터 불러오기
async function loadPost() {
    const res = await fetch(`${backendUrl}/api/community/post/${postId}`, { credentials: 'include' });
    if (!res.ok) return alert("게시글 불러오기 실패");

    const data = await res.json();
    document.getElementById('title').value = data.post.title;
    document.getElementById('content').value = data.post.content;

    if (data.post.image_path) {
        document.getElementById('currentImage').src = data.post.image_path;
    } else {
        document.getElementById('currentImage').style.display = 'none';
    }
}

// ✅ 미리보기 기능
document.getElementById('image').addEventListener('change', function () {
    const file = this.files[0];
    const preview = document.getElementById('previewImage');

    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        preview.src = "";
        preview.style.display = "none";
    }
});

// ✅ 게시글 수정 요청
document.getElementById('editForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const formData = new FormData(this);

    const res = await fetch(`${backendUrl}/api/community/post/${postId}/edit`, {
        method: "POST",
        credentials: "include",
        body: formData
    });

    if (res.ok) {
        alert("수정 완료");
        location.href = `/page/community/post-view.php?post_id=${postId}`;
    } else {
        const err = await res.json();
        alert(err.error || "수정 실패");
    }
});

document.addEventListener('DOMContentLoaded', loadPost);
</script>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/common/footer.php'); ?>
</body>
</html>
