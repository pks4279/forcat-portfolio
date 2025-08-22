// 📄 /static/js/chatbot.js
// - 기본은 같은 오리진 상대경로 사용
// - window.FORCAT_CHAT_URL 이 있으면 그 값을 최우선 사용
// - /api/chat 이 없으면 /chat 로 폴백
// - 첫 메시지 전송 전에 /ping 으로 가벼운 헬스체크로 엔드포인트 자동 탐색

const CHAT_CANDIDATES = [
  (typeof window !== "undefined" && window.FORCAT_CHAT_URL) || null,
  "/api/chat",
  "/chat"
].filter(Boolean);

let __resolvedChatUrl = null;

async function resolveChatUrl() {
  if (__resolvedChatUrl) return __resolvedChatUrl;

  // 각 후보에 대해 /ping 체크 → 2xx면 채택, 404/405/502 등은 다음 후보
  for (const base of CHAT_CANDIDATES) {
    const ping = base.endsWith("/ping") ? base : `${base.replace(/\/$/, "")}/ping`;
    try {
      const r = await fetch(ping, { method: "GET", credentials: "include", cache: "no-store" });
      if (r.ok) {
        __resolvedChatUrl = base.replace(/\/$/, ""); // 캐시
        return __resolvedChatUrl;
      }
      // 404/405/502/503은 다음 후보 시도
      if ([404, 405, 502, 503].includes(r.status)) continue;
      // 그 외 상태는 일단 채택(일부 환경에서 ping 미구현일 수 있음)
      __resolvedChatUrl = base.replace(/\/$/, "");
      return __resolvedChatUrl;
    } catch (_) {
      // 네트워크 에러 → 다음 후보
    }
  }

  // 전부 실패하면 첫 후보를 반환(마지막 방어)
  __resolvedChatUrl = CHAT_CANDIDATES[0].replace(/\/$/, "");
  return __resolvedChatUrl;
}

function toggleChatbot() {
  const chatWin = document.getElementById("chatbotWindow");
  const cur = chatWin.style.display;
  chatWin.style.display = (cur === "none" || !cur) ? "flex" : "none";
}

function handleKey(event) {
  if (event.key === "Enter") sendMessage();
}

async function sendMessage() {
  const input = document.getElementById("userInput");
  const btn   = document.getElementById("sendBtn"); // 있으면 비활성화용
  const userMessage = (input?.value || "").trim();
  if (!userMessage) return;

  appendMessage("나", userMessage);
  if (input) input.value = "";
  if (btn)   btn.disabled = true;

  const body = JSON.stringify({ message: userMessage });

  let replyText = "서버 오류가 발생했어요 😿";
  try {
    // 1) 미리 해둔 엔드포인트(또는 자동 탐색)
    let url = await resolveChatUrl();

    // 2) 전송
    let res = await fetch(url, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      credentials: "include",      // ✅ 쿠키 인증 필수
      body,
      cache: "no-store"
    });

    // 3) 404/405/502면 즉시 다른 후보도 시도
    if ([404, 405, 502, 503].includes(res.status)) {
      __resolvedChatUrl = null; // 캐시 무효화 후 재탐색
      url = await resolveChatUrl();
      res = await fetch(url, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body,
        cache: "no-store"
      });
    }

    let payload = null;
    try { payload = await res.json(); } catch { payload = null; }

    if (res.status === 401) {
      replyText = "로그인이 필요해요 😿";
    } else if (res.ok) {
      replyText = (payload && payload.reply) || "응답이 없어요 😿";

      // ✅ 챗봇이 일정 생성했다면 즉시 화면 갱신 트리거
      if (Array.isArray(payload?.created_schedule_ids) && payload.created_schedule_ids.length > 0) {
        if (typeof window.reloadSchedules === "function") {
          try { await window.reloadSchedules(); } catch (e) { console.warn("[chatbot] reloadSchedules() failed:", e); }
        }
        try { window.dispatchEvent(new CustomEvent("forcat:schedule-updated")); } catch {}
        try { if (window.parent && window.parent !== window) window.parent.postMessage({ type: "forcat:schedule-updated" }, "*"); } catch {}
      }
    } else {
      replyText = (payload && (payload.error || payload.message)) || replyText;
    }
  } catch (err) {
    console.error("❌ 챗봇 오류:", err);
  } finally {
    appendMessage("냥냥이", replyText);
    if (btn) btn.disabled = false;
  }
}

function appendMessage(sender, text) {
  const messagesDiv = document.getElementById("chatbotMessages");
  const messageEl = document.createElement("div");
  messageEl.classList.add("chatbot-message");
  messageEl.innerHTML = `<strong>${sender}:</strong> ${text}`;
  messagesDiv.appendChild(messageEl);
  messagesDiv.scrollTop = messagesDiv.scrollHeight;
}

// 선택: 페이지 로드시 미리 엔드포인트 캐싱
document.addEventListener("DOMContentLoaded", () => { resolveChatUrl().catch(() => {}); });
