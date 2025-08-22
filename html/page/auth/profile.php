<!-- page/auth/profile.php -->

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>닉네임 설정하기 - ForCat</title>
    <link rel="stylesheet" href="/static/css/login.css">
</head>
<body>
    <div class="card">
        <div class="cat-icon">🐾</div>

        <h1 class="title">닉네임 설정하기</h1>
        <p class="subtitle">집사님의 닉네임을 입력해주세요!<br></p>
        <br>

        <!-- ✅ form 대신 JS로 처리 -->
        <div class="form-group">
            <label class="form-label">🐱 닉네임</label>
            <input type="text" class="form-input" id="nicknameInput" placeholder="예: 별냥이 집사" required>
        </div>

        <button type="button" class="submit-btn" onclick="submitNickname()">💖 저장하기</button>

        <p class="login-link">
            ⬅ <a href="/index.php">메인으로 돌아가기</a>
        </p>

        <div class="footer-main">
            당신의 고양이와 함께하는 여정을 응원할게요! <br>
            <div class="footer-cats">🐾 Made with 🧡 for cat lovers 🐾</div>
        </div>
    </div>

    <script>
        async function submitNickname() {
            const nickname = document.getElementById("nicknameInput").value.trim();

            if (!nickname) {
                alert("닉네임을 입력해주세요!");
                return;
            }

            try {
                const res = await fetch("/api/update_nickname", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    credentials: "include",
                    body: JSON.stringify({ custom_nickname: nickname })
                });

                const data = await res.json();
                if (res.ok) {
                    alert("✅ 닉네임이 저장되었습니다!");
                    window.location.href = "/index.php";
                } else {
                    alert("❌ 저장 실패: " + (data.error || "알 수 없는 오류"));
                }

            } catch (err) {
                console.error("❌ 오류:", err);
                alert("서버 오류가 발생했습니다.");
            }
        }
    </script>
</body>
</html>

