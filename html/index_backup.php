<!-- 📄 /var/www/html/index.php -->

<?php include("./common/header.php"); ?>

    <main class="main">
        <!-- 환영 섹션 -->
        <section class="welcome-section">
            <div class="cat-animation">
                <img src="/static/img/ForCatIndex.png" alt="메인화면 아이콘"
                style="width: 200px; height: auto; border-radius: 50%; object-fit: cover;">
            </div>
            <!-- <h1>환영합니다, 집사님! 🐾</h1> -->
            <h1 id="welcomeMessage">확인 중...</h1>
            <p>ForCat과 함께, 스마트한 냥이 관리</p>
        </section>
        
        <!-- 통계 섹션 -->
        <section class="stats-section">
            <h2>My ForCat</h2>
            <div class="stats-grid">
                <div class="stat-item"><div class="stat-number">0</div><div class="stat-label">키우는 고양이</div></div>
                <div class="stat-item"><div class="stat-number">0</div><div class="stat-label">작성한 글</div></div>
                <div class="stat-item"><div class="stat-number">0</div><div class="stat-label">작성한 댓글</div></div>
                <div class="stat-item"><div class="stat-number">0</div><div class="stat-label">받은 좋아요</div></div>
            </div>
        </section>
    
        <script>
        document.addEventListener("DOMContentLoaded", () => {
            (async () => {
                const res = await fetch("/api/me", {
                    method: "GET",
                    credentials: "include"
                });
                const data = await res.json();
                if (res.ok && data.email) {
                    document.getElementById("welcomeMessage").innerText = `집사님 환영합니다!`;
                } else {
                    console.warn("JWT 상태 확인 실패", data);
                    document.getElementById("welcomeMessage").innerText = "로그인이 필요합니다.";
                }
            })();
        });
        </script>

        <!--사용자 통계 정보 JS-->
        <script>
        document.addEventListener("DOMContentLoaded", () => {
            (async () => {
                const res = await fetch("/api/statistics", {
                    method: "GET",
                    credentials: "include"
                });
                const data = await res.json();
                if (res.ok) {
                    const numbers = document.querySelectorAll(".stat-number");
                    if (numbers.length === 4) {
                        numbers[0].innerText = data.cats;
                        numbers[1].innerText = data.posts;
                        numbers[2].innerText = data.comments;
                        numbers[3].innerText = data.likes;
                    } else {
                        console.warn("통계 DOM 요소 수 불일치");
                    }
                } else {
                    console.warn("통계 데이터 오류", data);
                }
            })();
        });
        </script>


        <!-- 기능 카드 섹션 -->
        <div class="cards-grid">
            <div class="card">
                <div class="card-icon">🐈</div>
                <h3>내 고양이 관리</h3>
                <p>건강, 식사, 놀이 기록을 관리해보세요</p>
                <a href="/page/cats/manage-cats.php" class="card-btn">관리하기</a>
            </div>

            <div class="card">
                <div class="card-icon">📅</div>
                <h3>스케쥴</h3>
                <p>내 고양이의 모든 일정을 한눈에 관리해보세요</p>
                <a href="/page/main/calendar.php"class="card-btn">일정 관리</a>
            </div>

            <div class="card">
                <div class="card-icon">💬</div>
                <h3>커뮤니티</h3>
                <p>다른 집사들과 소통해보세요</p>
                <a href="/page/community/community.php" class="card-btn">참여하기</a>
            </div>

            <div class="card">
                <div class="card-icon">🛒</div>
                <h3>냥냥 쇼핑</h3>
                <p>고양이 용품을 특가로 구매해보세요</p>
                <a href="/page/etc/shopping.php" class="card-btn">쇼핑하기</a>
            </div>

            <div class="card">
                <div class="card-icon">📚</div>
                <h3>고양이 백과</h3>
                <p>키우기 팁과 건강 정보를 알아보세요</p>
                <a href="/page/encyclopedia/encyclopedia.php" class="card-btn">학습하기</a>
            </div>

            <div class="card">
                <div class="card-icon">📍</div>
                <h3>내 주변 냥 스팟</h3>
                <p>주변 냥 스팟을 한눈에 찾아보세요</p>
                <a href="/page/main/nearby-facilities.php"class="card-btn">찾아보기</a>
            </div>
        </div>
    </main>

<?php include("./common/footer.php"); ?>