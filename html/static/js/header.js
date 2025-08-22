window.addEventListener("DOMContentLoaded", () => {
    const userMenu = document.getElementById("userMenu");
    const nicknameSpan = document.getElementById("nickname");

    // 닉네임 업데이트 함수
    const updateUserMenu = async () => {
        try {
            const res = await fetch("/api/me", {
                method: "GET",
                credentials: "include"
            });

            const raw = await res.text();
            const data = JSON.parse(raw);

            if (res.ok && data.logged_in) {
                const nickname = data.nickname?.trim() ? data.nickname : data.email;

                userMenu.innerHTML = `
                    <span>${nickname}</span>
                    <a href="/page/auth/profile.php" style="margin: 0 10px; font-size: 14px;">닉네임 설정</a>
                    <button class="logout-btn" id="logoutBtn">로그아웃</button>
                `;

                // 로그아웃 이벤트 바인딩
                document.getElementById("logoutBtn").addEventListener("click", async () => {
                    const logoutRes = await fetch("/api/logout", {
                        method: "POST",
                        credentials: "include"
                    });
                    if (logoutRes.ok) {
                        alert("👋 로그아웃 되었습니다!");
                        window.location.reload();
                    } else {
                        alert("❌ 로그아웃 실패!");
                    }
                });
            } else {
                // 비로그인 상태 유지
                userMenu.innerHTML = `
                    <span></span>
                    <button class="logout-btn" onclick="location.href='/page/auth/login.php'">로그인</button>
                `;
            }
        } catch (err) {
            console.error("❌ 로그인 상태 확인 중 오류:", err);
        }
    };

    // ✨ DOM 렌더링 이후 비동기 로그인 상태 확인 시작
    setTimeout(updateUserMenu, 100); // 약간의 지연을 주면 안정적임
});
