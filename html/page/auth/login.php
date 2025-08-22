<!-- /var/www/html/page/auth/login.php -->
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>로그인 페이지</title>
        <link rel="stylesheet" href="/static/css/login.css">
    </head>

    <body>
        <div class="card">
            <div class="cat-icon">
                <img src="/static/img/forcatuser.png" alt="고양이 얼굴 이모티콘"
                    style="width: 60px; height: auto; border-radius: 50%; object-fit: cover; margin-bottom: 5px;">
            </div>
            
            <h1 class="title">만나서 반가워요! 🐾</h1>
            <p class="subtitle">가족들이 기다리고 있어요</p>
            
            <div class="social-buttons">
                <button class="social-btn google-btn" onclick="window.location.href='/auth/google'">
                    <div class="social-icon google-icon">G</div> Google로 로그인
                </button>
                <button class="social-btn naver-btn" onclick="window.location.href='/auth/naver'">
                    <div class="social-icon naver-icon">N</div> 네이버로 로그인
                </button>
                <button class="social-btn kakao-btn" onclick="window.location.href='/auth/kakao'">
                    <div class="social-icon kakao-icon">K</div> 카카오로 로그인
                </button>
            
            
            </div>
            
            <form id="loginForm">
                <div class="form-group">
                    <label class="form-label">📧 이메일 주소</label>
                    <input type="email" class="form-input" name="email" id="email" placeholder="meow@example.com" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">🔒 비밀번호</label>
                    <div class="password-group">
                        <input type="password" class="form-input" name="password" id="password" placeholder="비밀번호를 입력해주세요" required>
                        <button type="button" class="password-toggle" onclick="togglePassword()">👁️</button>
                    </div>
                </div>
                
                <div class="form-options">
                    <div class="checkbox-group">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">로그인 상태 유지</label>
                    </div>
                    <a href="reset_password.php" class="forgot-password">비밀번호 찾기</a>
                </div>
                
                <button type="submit" class="submit-btn">💜 로그인</button>
            </form>

            <div style="margin-top: 2px; text-align: center;">
                <a href="signup.php" class="submit-btn" style="display: inline-block; text-decoration: none;">
                    💖 회원 가입
                </a>
            </div>

            <p class="signup-link">
                <a href="/">메인페이지로 돌아가기</a>
            </p>
            
            <div class="footer-cats">🐱 Welcome back, cat lover! 💜 🐱</div>
        </div>
        <script src="/static/js/login.js"></script>
    </body>
</html>
