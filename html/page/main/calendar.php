<?php
// 📄 /page/main/calendar.php

function decode_jwt_unsafe($jwt) {
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return null;
    $payload = $parts[1];
    $decoded = base64_decode(strtr($payload, '-_', '+/'));
    return json_decode($decoded, true);
}

$jwt = $_COOKIE['access_token'] ?? '';
$data = decode_jwt_unsafe($jwt);
$email = $data['sub'] ?? null;

if (!$email) {
    http_response_code(401);
    echo "🔒 로그인이 필요합니다.";
    exit;
}
?>
<?php include '../../common/header.php'; ?>

<script>
  // 서버 값 전달 (JWT는 사용하지 않지만, 필요시 참조용)
  const JWT = "<?= htmlspecialchars($jwt, ENT_QUOTES, 'UTF-8') ?>";
  // ✅ 이제 고양이 목록은 API로 불러옵니다.
  window.cats = [];
</script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css">
<link rel="stylesheet" href="/static/css/calendar.css">

<main class="main">
  <div class="page-header">
    <h1>AI 고양이 일정 관리 📋</h1>
    <p>AI가 똑똑하게 관리해주는 우리 냥이 스케줄러</p>
  </div>

  <div class="calendar-container">
    <div id="calendar"></div>

    <div class="ai-panel">
      <h3>내가 등록한 일정</h3>
      <div id="schedule-list"><p>등록된 일정이 여기에 표시됩니다.</p></div>
      <div id="ai-recommendation" style="margin-top: 1rem;"></div>
    </div>
  </div>
</main>

<!-- 일정 추가 모달 -->
<div class="modal-overlay" id="scheduleModal" style="display:none;">
  <div class="modal-content">
    <div class="modal-header">
      <h2>새 일정 추가</h2>
      <button class="close-btn" onclick="closeModal()">&times;</button>
    </div>
    <form id="scheduleForm">
      <div class="form-group">
        <label for="catSelect">고양이 선택</label>
        <select id="catSelect" required></select>
      </div>
      <div class="form-group">
        <label for="scheduleType">일정 종류</label>
        <select id="scheduleType" required>
          <option value="">선택하세요</option>
          <option value="vaccination">예방접종</option>
          <option value="deworming">구충제</option>
          <option value="checkup">정기검진</option>
          <option value="grooming">미용</option>
        </select>
      </div>
      <div class="form-group">
        <label for="scheduleDate">날짜</label>
        <input type="date" id="scheduleDate" required>
      </div>
      <div class="ai-advice" id="aiAdvice" style="display:none;"></div>
      <div class="modal-footer">
        <button type="submit" class="submit-btn">저장하기</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
  // 전역(진짜 window 스코프)
  window.scheduleData = [];
  window.calendarRef = null;

  /* -------------------- 타입 표시 매핑 -------------------- */
  function getScheduleTypeText(type) {
    const map = {
      vaccination: "예방접종",
      deworming:  "구충제",
      checkup:    "정기검진",
      grooming:   "미용",
      "예방접종":"예방접종","접종":"예방접종","백신":"예방접종",
      "구충제":"구충제","구충":"구충제","심장사상충":"구충제",
      "정기검진":"정기검진","검진":"정기검진","병원":"정기검진","내원":"정기검진",
      "미용":"미용","그루밍":"미용","목욕":"미용","발톱":"미용",
    };
    return map[type] || "기타";
  }

  /* -------------------- 모달 -------------------- */
  function openModal(date) {
    document.getElementById('scheduleDate').value = date || "";
    document.getElementById('scheduleModal').style.display = 'flex';
    document.getElementById('aiAdvice').style.display = 'none';
  }
  function closeModal() {
    document.getElementById('scheduleModal').style.display = 'none';
  }

  /* -------------------- 렌더 유틸 -------------------- */
  function populateCatSelect() {
    const sel = document.getElementById('catSelect');
    sel.innerHTML = "";
    if (!window.cats.length) {
      const opt = document.createElement('option');
      opt.value = "";
      opt.textContent = "등록된 고양이가 없습니다";
      sel.appendChild(opt);
      sel.disabled = true;
      return;
    }
    sel.disabled = false;
    window.cats.forEach(cat => {
      const opt = document.createElement('option');
      opt.value = cat.id;
      opt.textContent = cat.name;
      sel.appendChild(opt);
    });
  }

  function renderScheduleList() {
    const container = document.getElementById("schedule-list");
    if (!window.scheduleData.length) {
      container.innerHTML = "<p>등록된 일정이 없습니다.</p>";
      return;
    }
    const items = window.scheduleData.map(ev => {
      const cat = window.cats.find(c => c.id == ev.cat_id);
      return `<li><strong>${cat?.name ?? '이름 없음'}: ${getScheduleTypeText(ev.type)}</strong> - ${ev.date}</li>`;
    }).join("");
    container.innerHTML = `<ul>${items}</ul>`;
  }

  function getAgeInMonths(birthday) {
    if (!birthday) return 0;
    const birthDate = new Date(birthday);
    const today = new Date();
    return (today.getFullYear() - birthDate.getFullYear()) * 12 + (today.getMonth() - birthDate.getMonth());
  }

  function generateFuturePlan() {
    const box = document.getElementById("ai-recommendation");
    if (!box || !window.cats.length) return;
    const cat = window.cats[0];
    const age = getAgeInMonths(cat.birth_date);
    box.innerHTML = `
      <ul>
        <li><strong>${cat.name}</strong> (만 ${Math.floor(age/12)}세 ${age%12}개월)</li>
        <li><strong>연간 추가접종:</strong> 1년마다 필요</li>
        <li><strong>정기 구충:</strong> 매달 1회 권장</li>
        <li><strong>정기 검진:</strong> ${age >= 84 ? '6개월마다' : '1년마다'} 권장</li>
      </ul>`;
  }

  /* -------------------- 서버 동기화 -------------------- */
  async function loadCats() {
    try {
      const res = await fetch("/api/schedule/my-cats", {
        method: "GET",
        credentials: "include",
        cache: "no-store"
      });
      if (res.status === 401) {
        alert("로그인이 필요합니다.");
        location.href = "/page/auth/login.php";
        return false;
      }
      if (!res.ok) throw new Error("고양이 목록 불러오기 실패");
      window.cats = await res.json();
      populateCatSelect();
      return true;
    } catch (e) {
      console.error("[calendar] loadCats error:", e);
      alert("고양이 목록을 불러오지 못했습니다.");
      return false;
    }
  }

  async function reloadSchedules() {
    try {
      const res = await fetch("/api/schedule/list", {
        method: "GET",
        credentials: "include",
        cache: "no-store"
      });
      if (!res.ok) {
        if (res.status === 401) {
          alert("로그인이 필요합니다.");
          location.href = "/page/auth/login.php";
        }
        return;
      }
      window.scheduleData = await res.json();

      if (window.calendarRef) {
        window.calendarRef.removeAllEvents();
        window.scheduleData.forEach(ev => {
          const cat = window.cats.find(c => c.id == ev.cat_id);
          window.calendarRef.addEvent({
            title: `${cat?.name ?? '이름 없음'}: ${getScheduleTypeText(ev.type)}`,
            start: ev.date
          });
        });
      }
      renderScheduleList();
    } catch (e) {
      console.error("[calendar] reloadSchedules error:", e);
    }
  }
  window.reloadSchedules = reloadSchedules; // 챗봇용 훅

  /* -------------------- 초기화 -------------------- */
  window.addEventListener('DOMContentLoaded', async () => {
    // FullCalendar
    window.calendarRef = new FullCalendar.Calendar(document.getElementById('calendar'), {
      initialView: 'dayGridMonth',
      headerToolbar: { left:'prev,next today', center:'title', right:'dayGridMonth,timeGridWeek' },
      dateClick: info => openModal(info.dateStr),
    });
    window.calendarRef.render();

    const ok = await loadCats();   // ✅ 먼저 고양이 목록 가져오기
    if (ok) {
      await reloadSchedules();     // ✅ 가져온 cats 기준으로 일정 렌더
      generateFuturePlan();        // 추천 박스
    }

    // 수동 추가 폼
    document.getElementById('scheduleForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!window.cats.length) {
        alert("먼저 고양이를 등록해주세요.");
        return;
      }
      const catId = document.getElementById('catSelect').value;
      const type  = document.getElementById('scheduleType').value;
      const date  = document.getElementById('scheduleDate').value;
      const cat   = window.cats.find(c => c.id == catId);
      const payload = { cat_id: Number(cat.id), title: `${cat.name}: ${getScheduleTypeText(type)}`, type, date };

      try {
        const res = await fetch("/api/schedule/add", {
          method: "POST",
          credentials: "include",              // ✅ 쿠키 전송
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
          cache: "no-store"
        });

        const ct = res.headers.get("content-type") || "";
        const result = ct.includes("application/json") ? await res.json() : await res.text();

        if (res.status === 401) {
          alert("로그인이 필요합니다.");
          location.href = "/page/auth/login.php";
          return;
        }
        if (!res.ok) throw new Error((result && result.error) || "일정 저장 실패");

        closeModal();
        await reloadSchedules(); // 저장 성공 후 즉시 동기화
      } catch (err) {
        alert("❌ 저장 실패: " + err.message);
      }
    });

    // 챗봇 이벤트 훅
    window.addEventListener('forcat:schedule-updated', reloadSchedules);
    window.addEventListener("message", (e) => {
      if (e?.data?.type === "forcat:schedule-updated") reloadSchedules();
    });
  });
</script>

<?php include '../../common/footer.php'; ?>
