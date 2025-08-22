// html/static/login.js
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const toggleBtn = document.querySelector('.password-toggle');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleBtn.textContent = '🙈';
    } else {
        passwordInput.type = 'password';
        toggleBtn.textContent = '👁️';
    }
}
function getCookie(name) {
  const v = document.cookie.match('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)');
  return v ? decodeURIComponent(v[1]) : null;
}

// 공통: CSRF 헤더 자동 부착 fetch 래퍼
async function apiFetch(url, options = {}) {
  const opts = { credentials: "include", ...options };
  const method = (opts.method || "GET").toUpperCase();

  if (["POST","PUT","PATCH","DELETE"].includes(method)) {
    const csrf = getCookie("csrf_access_token"); // Flask-JWT-Extended 기본 쿠키명
    if (csrf) {
      opts.headers = { ...(opts.headers || {}), "X-CSRF-TOKEN": csrf };
    }
  }
  return fetch(url, opts);
}

// ✅ 소셜 로그인 버튼들
document.addEventListener("DOMContentLoaded", () => {

    const params = new URLSearchParams(window.location.search);
    const nextPage = params.get("next") || document.referrer || "/";
    const ORIGIN = "https://forcat.cloud";
    sessionStorage.setItem("prevPage", nextPage);

    document.querySelector(".google-btn").addEventListener("click", () => {
        window.location.href = `${ORIGIN}/auth/google`;
    });
    document.querySelector(".naver-btn").addEventListener("click", () => {
        window.location.href = `${ORIGIN}/auth/naver`;
    });
    document.querySelector(".kakao-btn").addEventListener("click", () => {
        window.location.href = `${ORIGIN}/auth/kakao`;
    });

    // ✅ 일반 로그인 버튼 처리
    const loginForm = document.getElementById('loginForm');
    if (!loginForm) return;
    loginForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        sessionStorage.setItem("prevPage", document.referrer || "/");

        const btn = this.querySelector('.submit-btn');
        btn.textContent = '로그인 중...';
        btn.disabled = true;

        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value.trim();

        if (!email || !password) {
            alert("이메일과 비밀번호를 모두 입력하세요.");
            btn.textContent = '로그인';
            btn.disabled = false;
            return;
        }

        try {
            const res = await fetch("/api/login", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                credentials: "include",  // ✅ JWT 쿠키 저장을 위해 필요
                body: JSON.stringify({ email, password })
            });

            const data = await res.json();

            if (res.ok) {
                alert(`${data.nickname || "사용자"}님, 환영합니다!`);

                const prev = sessionStorage.getItem("prevPage");
                sessionStorage.removeItem("prevPage");

                setTimeout(() => {
                    window.location.href = prev || "/";
                }, 1500);
            } else {
                alert("❌ 로그인 실패: " + (data.msg || "이메일 또는 비밀번호 오류"));
                btn.textContent = '로그인';
                btn.disabled = false;
            }
        } catch (error) {
            console.error("로그인 요청 중 오류 발생:", error);
            alert("서버와 통신 중 오류가 발생했습니다.");
            btn.textContent = '로그인';
            btn.disabled = false;
        }
    });
});
