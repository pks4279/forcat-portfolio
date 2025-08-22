<!-- page/auth/signup.php -->
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>ForCat 가족 되기 - 회원가입</title>
    <link rel="stylesheet" href="/static/css/login.css">
</head>
<body>
    <div class="card">
        <div class="cat-icon">
            <img src="/static/img/forcatuser.png" alt="고양이 얼굴 이모티콘"
                    style="width: 60px; height: auto; border-radius: 50%; object-fit: cover; margin-bottom: 5px;">
        </div>
        
        <h1 class="title">forCat 가족이 되어주세요! 🐾</h1>
        <br><br>
        <form id="signupForm">
            <div class="form-group">
                <label class="form-label">👤 집사님의 이름</label>
                <input type="text" class="form-input" name="nickname" placeholder="집사님의 이름을 알려주세요" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">📧 이메일 주소</label>
                <input type="email" class="form-input" name="email" placeholder="meow@example.com" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">🔒 비밀번호</label>
                <input type="password" class="form-input" name="password" placeholder="고양이만 알 수 있는 비밀번호" required>
            </div>
            
            <button type="submit" class="submit-btn">💖 회원가입</button>
        </form>
        
        <p class="login-link">
            이미 ForCat 가족이신가요? <a href="login.php">로그인하기</a>
        </p>

        <div class="footer-main">
            가입하시면 우리의 <a href="#">이용약관</a>과 <a href="#">개인정보처리방침</a>에 동의하는 것으로 간주됩니다.
            <div class="footer-cats">🐱 Made with 🧡 for cat lovers 🐱</div>
        </div>
    </div>

    <script>
        document.getElementById("signupForm").addEventListener("submit", async function(e) {
            e.preventDefault();
            const form = e.target;
            const data = {
                nickname: form.nickname.value,
                email: form.email.value,
                password: form.password.value
            };

            const res = await fetch("/api/signup", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(data),
                credentials: "include"  // ✅ JWT 쿠키 전송 필수!
            });

            const result = await res.json();
            if (res.ok) {
                alert(result.nickname + "님 환영합니다!");
                window.location.href = "/index.php";
            } else {
                alert("⚠️ 회원가입 실패: " + (result.error || "알 수 없는 오류"));
            }
        });
    </script>
</body>
</html>
