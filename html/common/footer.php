<!-- 📄 /common/footer.php -->
<?php if (isset($styles))  echo $styles; ?>
<?php if (isset($content)) echo $content; ?>
<?php if (isset($scripts)) echo $scripts; ?>

</main>

<!-- 🐱 챗봇 -->
<div class="chatbot-toggle" onclick="toggleChatbot()">💬</div>
<div class="chatbot-window" id="chatbotWindow" style="display: none;">
  <div class="chatbot-header">🐱 냥냥이 챗봇</div>
  <div class="chatbot-messages" id="chatbotMessages"></div>
  <div class="chatbot-input">
    <input type="text" id="userInput" placeholder="메시지를 입력하세요..." onkeydown="handleKey(event)" />
    <button onclick="sendMessage()">전송</button>
  </div>
</div>

<!-- 푸터 -->
<footer class="footer">
  <div class="footer-content">
    <p>🐱 ForCat - 집사들을 위한 특별한 공간</p>
    <p>&copy; 2025 ForCat. All rights reserved.</p>
  </div>
</footer>

<!-- 전역 스크립트 -->
<script src="/static/js/chatbot.js"></script>
<script src="/static/js/index.js"></script>

<script>
  window.addEventListener("DOMContentLoaded", async () => {
    const res = await fetch("/api/me", { credentials: "include" });
    const userMenu = document.getElementById("userMenu");

    if (res.ok) {
      const data = await res.json();
      userMenu.innerHTML = `
        <span>${data.email}</span>
        <a href="/html/profile.php" style="margin: 0 10px; font-size: 14px;">닉네임 설정</a>
        <button class="logout-btn" id="logoutBtn">로그아웃</button>
      `;
    }

    const logoutBtn = document.getElementById("logoutBtn");
    if (logoutBtn) {
      logoutBtn.addEventListener("click", async () => {
        const r = await fetch("/api/logout", { method: "POST", credentials: "include" });
        if (r.ok) {
          alert("👋 로그아웃 되었습니다!");
          window.location.reload();
        } else {
          alert("로그아웃 실패!");
        }
      });
    }
  });

    async function sendChat(message) {
    const res = await fetch("/chat", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include", // 쿠키 인증
        body: JSON.stringify({ message })
    });
    const data = await res.json();

    // 챗창 출력
    appendChatbotReply(data.reply ?? "");

    // ✅ 서버가 일정 생성에 성공하면 즉시 신호 발사
    if (Array.isArray(data.created_schedule_ids) && data.created_schedule_ids.length > 0) {
        window.dispatchEvent(new CustomEvent("forcat:schedule-updated"));
    }
    }
</script>
</body>
</html>
