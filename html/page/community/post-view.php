<?php
// 📄 /page/community/post-view.php
$postId = $_GET['post_id'] ?? null;
if (!$postId || !is_numeric($postId)) {
    echo "<script>alert('잘못된 접근입니다.'); location.href='/page/community/community.php';</script>";
    exit;
}

include($_SERVER['DOCUMENT_ROOT'] . '/page/etc/backend_connection.php'); // DB 연결 포함 (이미 되어있으면 생략)

pg_query_params($db,
    "UPDATE community_posts SET view_count = view_count + 1 WHERE id = $1",
    array($postId)
);

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>게시글 보기 - ForCat</title>
    <link rel="stylesheet" href="/static/css/post.css">
</head>
<body>
<?php include($_SERVER['DOCUMENT_ROOT'] . '/common/header.php'); ?>

<main class="main">
    <div class="post-container">
        <div class="post-header">
            <h1 id="postTitle"></h1>
            <div class="post-meta">
                <span id="postAuthor"></span>
                <span id="postDate"></span>
            </div>
        </div>
        <div class="post-content" id="postContent" style="margin-bottom: 0; padding: 0; line-height: 1.4;"></div>

        <!-- ✅ 이미지 위치 -->
        <div id="postImage" style="margin-top: 10px;"></div>

        <!-- 목록으로/수정/삭제 -->
        <div class="post-buttons" style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px;">
    
            <div>
                <a href="/page/community/community.php" class="btn">목록으로</a>
            </div>

            <div>
                <button id="editPostBtn" style="display: none;" class="btn">수정</button>
                <button id="deletePostBtn" style="display: none;" class="btn">삭제</button>
            </div>

        </div>

    <div class="comments-section">
        <!-- ✅ 댓글 타이틀과 좋아요를 같은 줄에 정렬 -->
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin: 0;">댓글</h2>
            <div class="like-box" style="display: flex; align-items: center; gap: 5px;">
                <button id="likeBtn" onclick="toggleLike()" style="background: none; border: none; font-size: 18px; cursor: pointer;">❤️</button>
                <span id="likeCount">0</span>
            </div>
        </div>

        <ul class="comment-list" id="commentList"></ul>

        <!-- ✅ 댓글 작성 -->
        <form class="comment-form" id="commentForm">
            <textarea id="commentInput" placeholder="따뜻한 댓글을 남겨주세요." rows="3" required></textarea>
            <button type="submit">등록</button>
        </form>
    </div>

</main>

<script>
const postId = "<?= $postId ?>";
const backendUrl = "https://forcat.cloud";
let loggedInUser = null;

// ✅ 게시글 + 댓글 조회
async function fetchPost() {
    try {
        const res = await fetch(`${backendUrl}/api/community/post/${postId}`, { credentials: 'include' });
        const data = await res.json();

        if (!data.post) {
            document.querySelector('.main').innerHTML = '<h1>존재하지 않는 게시글입니다. 😿</h1>';
            return;
        }

        const post = data.post;
        loggedInUser = data.nickname;

        // 게시글 렌더링
        document.title = `${post.title} - ForCat`;
        document.getElementById('postTitle').textContent = post.title;
        document.getElementById('postAuthor').textContent = `작성자: ${post.author}`;
        document.getElementById('postDate').textContent = `작성일: ${new Date(post.created_at).toLocaleString()}`;
        const contentDiv = document.getElementById('postContent');
        const postImageDiv = document.getElementById('postImage');
        contentDiv.innerHTML = post.content.replace(/\n/g, "<br>");
        postImageDiv.innerHTML = "";  // 🔧 기존 이미지 제거

        if (post.image_path) {
            const img = document.createElement("img");
            img.src = post.image_path;
            img.alt = "첨부 이미지";
            img.style = "max-width: 80%; height: auto;";
            postImageDiv.appendChild(img);
        }

        if (data.logged_in && loggedInUser === post.author) {
            document.getElementById('editPostBtn').style.display = 'inline-block';
            document.getElementById('deletePostBtn').style.display = 'inline-block';
        }

        renderComments(data.comments || []);
    } catch (err) {
        console.error("❌ 게시글 로딩 실패:", err);
        document.querySelector('.main').innerHTML = '<h2>게시글을 불러오는 데 실패했습니다.</h2>';
    }
}

// ✅ 댓글 렌더링 (대댓글 포함, 최대 3단계)
function renderComments(comments) {
    const list = document.getElementById('commentList');
    list.innerHTML = '';

    const map = {};
    comments.forEach(c => map[c.id] = { ...c, replies: [] });

    comments.forEach(c => {
        if (c.parent_id && map[c.parent_id]) {
            map[c.parent_id].replies.push(map[c.id]);
        }
    });

    comments
        .filter(c => !c.parent_id)
        .forEach(c => list.appendChild(renderCommentItem(map[c.id], 0)));
}

function renderCommentItem(comment, level) {
    const li = document.createElement('li');
    li.className = `comment-item level-${level}`;
    li.id = `comment-${comment.id}`;

    const canEdit = loggedInUser === comment.nickname;

    li.innerHTML = `
        <div class="comment-main">
            <div>
                <span class="comment-author">${comment.nickname}</span>
                <span class="comment-date">${new Date(comment.created_at).toLocaleString()}</span>
                ${loggedInUser ? `<a href="#" class="reply-toggle-btn" onclick="toggleReplyForm(${comment.id}, ${level}); return false;">[답글쓰기]</a>` : ''}
            </div>
            
            <div class="comment-actions" style="text-align:right;">
                ${canEdit ? `
                    <a href="#" onclick="toggleEditForm(${comment.id}); return false;" class="comment-action-link">[수정]</a>
                    <a href="#" onclick="deleteComment(${comment.id}); return false;" class="comment-action-link" >[삭제]</a>
                ` : ''}
            </div>
        </div>
        <p class="comment-content" id="comment-content-${comment.id}">${comment.content}</p>
        <form style="display:none;" id="edit-form-${comment.id}" onsubmit="submitEdit(event, ${comment.id})">
            <input type="text" name="content" value="${comment.content}" required>
            <button type="submit">수정</button>
        </form>
    `;

    if (comment.replies && level < 2) {
        const replyUl = document.createElement('ul');
        replyUl.className = 'reply-list';
        comment.replies.forEach(r => replyUl.appendChild(renderCommentItem(r, level + 1)));
        li.appendChild(replyUl);
    }

    return li;
}

// ✅ 댓글 등록
async function submitComment(e) {
    e.preventDefault();
    const content = document.getElementById('commentInput').value.trim();
    if (!content) return alert("댓글을 입력해주세요.");

    const res = await fetch(`${backendUrl}/api/community/post/${postId}/comment`, {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ content })
    });

    if (res.ok) {
        document.getElementById('commentInput').value = '';
        fetchPost();
    } else {
        const err = await res.json();
        alert(err.error || "댓글 등록 실패");
    }
}

// ✅ 대댓글 등록
function toggleReplyForm(parentId, level) {
    document.querySelectorAll('.inline-reply-form').forEach(f => f.remove());
    if (level >= 2) return alert("⚠️ 답글은 최대 3단계까지만 작성할 수 있습니다.");

    const form = document.createElement('form');
    form.className = 'inline-reply-form';
    form.innerHTML = `
        <textarea name="reply" rows="2" required></textarea>
        <button type="submit">답글 쓰기</button>
    `;
    form.onsubmit = async (e) => {
        e.preventDefault();
        const content = form.elements['reply'].value.trim();
        if (!content) return;

        const res = await fetch(`${backendUrl}/api/community/post/${postId}/comment/${parentId}`, {
            method: "POST",
            credentials: "include",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ content })
        });

        if (res.ok) {
            fetchPost(); // 대댓글 목록 새로고침
        } else {
            alert("답글 실패");
        }
    };

    document.getElementById(`comment-${parentId}`).appendChild(form);
}

// ✅ 댓글 수정
function toggleEditForm(id) {
    const content = document.getElementById(`comment-content-${id}`);
    const form = document.getElementById(`edit-form-${id}`);
    if (form && content) {
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
        content.style.display = content.style.display === 'none' ? 'block' : 'none';
    }
}

async function submitEdit(e, id) {
    e.preventDefault();
    const input = e.target.elements['content'].value.trim();
    if (!input) return;

    const res = await fetch(`${backendUrl}/api/community/comment/${id}`, {
        method: "PATCH",  // ✅ PATCH로 변경
        credentials: "include",  // ✅ JWT 쿠키 인증
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ content: input })
    });

    if (res.ok) {
        fetchPost();  // ✅ 다시 댓글 목록 로딩
    } else {
        const err = await res.json();
        alert("❌ 수정 실패: " + (err.error || "오류 발생"));
    }
}

// ✅ 댓글 삭제
async function deleteComment(id) {
    if (!confirm("정말 삭제하시겠습니까?")) return;
    const res = await fetch(`${backendUrl}/api/community/comment/${id}`, {
        method: "DELETE",
        credentials: "include"
    });
    if (res.ok) fetchPost(); else alert("삭제 실패");
}

// ✅ 게시글 삭제
async function deletePost() {
    if (!confirm("정말 삭제하시겠습니까?")) return;
    const res = await fetch(`${backendUrl}/api/community/post/${postId}/delete`, {
        method: "POST",
        credentials: "include"
    });
    if (res.ok) {
        alert("삭제 완료");
        location.replace("/page/community/community.php");
    } else {
        alert("삭제 실패");
    }
}

// ✅ 게시글 수정
function goToEdit() {
    location.href = `/page/community/edit_post.php?post_id=${postId}`;
}

document.addEventListener("DOMContentLoaded", () => {
    fetchPost();
    document.getElementById('commentForm').addEventListener('submit', submitComment);
    document.getElementById('editPostBtn').addEventListener('click', goToEdit);
    document.getElementById('deletePostBtn').addEventListener('click', deletePost);
});

// 좋아요 버튼
async function toggleLike() {
    const res = await fetch(`${backendUrl}/api/community/post/${postId}/like`, {
        method: "POST",
        credentials: "include",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({})  // <- 빈 객체라도 반드시 필요함
    });

    const result = await res.json();
    updateLikeCount();
}

async function updateLikeCount() {
    const res = await fetch(`${backendUrl}/api/community/post/${postId}/likes`);
    const data = await res.json();
    document.getElementById("likeCount").textContent = data.count;
}

// 페이지 로딩 시 좋아요 수 조회
document.addEventListener("DOMContentLoaded", updateLikeCount);

</script>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/common/footer.php'); ?>
</body>
</html>
