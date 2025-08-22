<?php
// 📄 /page/cats/manage-cats.php

/* 1) 로그인 확인 (쿠키만 확인: 백엔드 인증은 API 호출 시 처리) */
function decode_jwt_unsafe($jwt) {
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return null;
    $payload = $parts[1];
    $decoded = base64_decode(strtr($payload, '-_', '+/'));
    return json_decode($decoded, true);
}
$jwt   = $_COOKIE['access_token'] ?? '';
$data  = decode_jwt_unsafe($jwt);
$email = $data['sub'] ?? null;
$logged_in = (bool)$email;
?>
<?php include '../../common/header.php'; ?>

<link rel="stylesheet" href="/static/css/manage-cats.css" />
<style>
  /* 버튼 동일 폭 & 정렬 */
  .cat-actions{display:flex;gap:8px;margin-top:8px}
  .cat-actions .btn{flex:1 1 0;padding:10px 12px;border:0;border-radius:8px;cursor:pointer;color:#fff}
  .cat-actions .edit-btn{background:#3b82f6}
  .cat-actions .delete-btn{background:#ef4444}
  .cat-actions .btn:hover{opacity:.92}
</style>

<main class="main">
  <section class="page-header">
    <h1>내 고양이 관리</h1>
    <button class="add-cat-btn" onclick="openModal()">+ 새 고양이 추가</button>
  </section>

  <!-- 목록 컨테이너 (JS로 렌더) -->
  <section class="cat-list" id="catList">
    <p>등록된 고양이가 없습니다.</p>
  </section>

  <!-- 고양이 추가/수정 모달 -->
  <div class="modal-overlay" id="catModal" style="display:none;">
    <div class="modal-content">
      <?php if ($logged_in): ?>
      <div class="modal-header">
        <h2 id="modalTitle">새 고양이 추가</h2>
        <button class="close-btn" onclick="closeModal()">&times;</button>
      </div>

      <form id="catForm" enctype="multipart/form-data">
        <input type="hidden" name="cat_id" id="catId">
        <div class="form-grid">
          <div class="form-group full-width">
            <label for="catName">이름</label>
            <input type="text" id="catName" name="name" required>
          </div>
          <div class="form-group">
            <label for="catBreed">품종</label>
            <input type="text" id="catBreed" name="breed">
          </div>
          <div class="form-group">
            <label for="catBirthday">생일</label>
            <input type="date" id="catBirthday" name="birth_date">
          </div>
          <div class="form-group">
            <label for="catGender">성별</label>
            <select id="catGender" name="gender" required>
              <option value="암컷">암컷</option>
              <option value="수컷">수컷</option>
              <option value="암컷 (중성화)">암컷 (중성화)</option>
              <option value="수컷 (중성화)">수컷 (중성화)</option>
            </select>
          </div>
          <div class="form-group">
            <label for="catWeight">몸무게 (kg)</label>
            <input type="number" id="catWeight" name="weight" step="0.1">
          </div>
          <div class="form-group full-width">
            <label for="catPhoto">사진 업로드</label>
            <input type="file" id="catPhoto" name="profile_image_file" accept="image/*">
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="submit-btn">저장하기</button>
        </div>
      </form>
      <?php else: ?>
      <div class="modal-header">
        <h2>로그인 후 이용 가능합니다</h2>
        <button class="close-btn" onclick="closeModal()">&times;</button>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<script>
  // ===== 쿠키/CSRF =====
  function getCookie(name){
    return document.cookie.split('; ')
      .find(r => r.startsWith(name + '='))?.split('=')[1] || '';
  }
  function _cleanToken(v){
    if (!v) return '';
    try { v = decodeURIComponent(v); } catch {}
    // 양끝 인용부호(인코딩된 %22 포함) 제거
    v = v.replace(/^%22|%22$/g, '');
    v = v.replace(/^"(.*)"$/, '$1').replace(/^'(.*)'$/, '$1');
    return v.trim();
  }
  function csrfHeader(){
    let t = _cleanToken(getCookie('csrf_access_token')) || _cleanToken(getCookie('csrf_refresh_token'));
    console.debug('[csrf]', t ? 'token loaded' : 'NO TOKEN');
    return t ? { 'X-CSRF-TOKEN': t, 'X-CSRF-Token': t } : {};
  }

  // ===== 유틸 =====
  function escapeHtml(s){
    return String(s ?? "").replace(/[&<>"']/g, m => (
      {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[m]
    ));
  }

  // ===== 이미지 경로(과거 레코드 방어) =====
  function imgUrl(p) {
    if (!p) return "/static/img/default-cat.png";
    if (/^https?:\/\//i.test(p)) return p;
    p = String(p).trim();
    if (!p.startsWith("/")) return "/static/img/default-cat.png"; // 파일명만 저장된 예전 데이터
    if (p.startsWith("/static/")) return p;
    if (p.startsWith("/uploads/")) return "/static" + p;
    return "/static/img/default-cat.png";
  }

  // ===== 모달 =====
  function openModal() {
    const m = document.getElementById('catModal');
    const f = document.getElementById('catForm');
    if (!f) { alert("로그인이 필요합니다."); return; }
    f.reset();
    f.setAttribute("data-mode","add");
    document.getElementById('catId').value = "";
    document.getElementById('modalTitle').textContent = "새 고양이 추가";
    m.style.display = 'flex';
  }
  function closeModal() { document.getElementById('catModal').style.display = 'none'; }
  function editCat(id, name, breed, birth_date, gender, weight, profile_image) {
    const m = document.getElementById('catModal');
    const f = document.getElementById('catForm');
    if (!f) { alert("로그인이 필요합니다."); return; }
    f.setAttribute("data-mode","edit");
    document.getElementById('modalTitle').textContent = "고양이 수정";
    document.getElementById('catId').value = id;
    document.getElementById('catName').value = name || "";
    document.getElementById('catBreed').value = breed || "";
    document.getElementById('catBirthday').value = birth_date || "";
    document.getElementById('catGender').value = gender || "암컷";
    document.getElementById('catWeight').value = (weight ?? "");
    m.style.display = 'flex';
  }

  // ===== 렌더 =====
  window.cats = [];
  function renderCats() {
    const box = document.getElementById('catList');
    if (!window.cats.length) { box.innerHTML = "<p>등록된 고양이가 없습니다.</p>"; return; }

    box.innerHTML = window.cats.map(cat => {
      const name   = cat.name || "";
      const breed  = cat.breed || "정보 없음";
      const bd     = cat.birth_date ? new Date(cat.birth_date).toISOString().slice(0,10) : "정보 없음";
      const gender = cat.gender || "정보 없음";
      const weight = (cat.weight ?? "") !== "" ? `${cat.weight}kg` : "정보 없음";
      const pimg   = imgUrl(cat.profile_image || "");

      return `
        <div class="cat-card">
          <img src="${pimg}" alt="${escapeHtml(name || "이름 없음")}" class="cat-card-img"
               onerror="this.onerror=null; this.src='/static/img/default-cat.png'">
          <div class="cat-card-content">
            <h3>${escapeHtml(name || "이름 없음")}</h3>
            <ul class="cat-info">
              <li><strong>품종:</strong> ${escapeHtml(breed)}</li>
              <li><strong>생일:</strong> ${escapeHtml(bd)}</li>
              <li><strong>성별:</strong> ${escapeHtml(gender)}</li>
              <li><strong>몸무게:</strong> ${escapeHtml(weight)}</li>
            </ul>
            <div class="cat-actions">
              <button type="button" class="btn edit-btn"
                onclick='editCat(${cat.id}, ${JSON.stringify(name)}, ${JSON.stringify(cat.breed || "")},
                                 ${JSON.stringify(cat.birth_date || "")}, ${JSON.stringify(cat.gender || "")},
                                 ${JSON.stringify(cat.weight ?? "")}, ${JSON.stringify(cat.profile_image || "")})'>
                수정
              </button>
              <button type="button" class="btn delete-btn" onclick="deleteCat(${cat.id})">삭제</button>
            </div>
          </div>
        </div>
      `;
    }).join("");
  }

  // ===== API =====
  async function loadCats() {
    try {
      const res = await fetch("/api/manage-cats", { credentials: "include", cache: "no-store" });
      if (res.status === 401) {
        alert("로그인이 필요합니다.");
        location.href = "/page/auth/login.php";
        return;
      }
      if (!res.ok) throw new Error("목록 조회 실패");
      const data = await res.json();
      window.cats = Array.isArray(data) ? data : (data && Array.isArray(data.cats) ? data.cats : []);
      renderCats();
    } catch (e) {
      console.error("[manage] loadCats error:", e);
      document.getElementById('catList').innerHTML = "<p>목록을 불러오지 못했습니다.</p>";
    }
  }

  async function deleteCat(catId) {
    if (!confirm("정말 삭제하시겠습니까?")) return;
    try {
      const form = new FormData();
      form.append("cat_id", String(catId));
      const res = await fetch("/api/delete-cat", {
        method: "POST",
        credentials: "include",
        headers: csrfHeader(),
        body: form
      });
      const ct = res.headers.get("content-type") || "";
      const payload = ct.includes("application/json") ? await res.json().catch(()=>null) : await res.text();

      if (res.status === 401) {
        alert("로그인이 필요합니다.");
        location.href = "/page/auth/login.php";
        return;
      }
      if (!res.ok || !(payload && payload.ok === true)) {
        console.error("[server/delete]", payload);
        throw new Error((payload && payload.error) || "삭제 실패");
      }
      await loadCats();
    } catch (e) {
      console.error("[manage] delete error:", e);
      alert("삭제 중 오류가 발생했습니다.");
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    loadCats(); // 최초 로드

    const form = document.getElementById("catForm");
    if (form) {
      form.addEventListener("submit", async (e) => {
        e.preventDefault();
        const formData = new FormData(form);
        const mode = (form.getAttribute("data-mode") || "add").toLowerCase();
        const apiUrl = mode === "edit" ? "/api/edit-cat" : "/api/add-cat";

        try {
          const headers = csrfHeader();
          // Network 탭에서 헤더가 실제로 붙는지 확인용
          if (headers['X-CSRF-TOKEN']) {
            console.debug('[fetch]', apiUrl, 'with CSRF');
          } else {
            console.warn('[fetch]', apiUrl, 'NO CSRF TOKEN');
          }

          const res = await fetch(apiUrl, {
            method: "POST",
            credentials: "include",
            headers,                 // ✅ CSRF 헤더 첨부
            body: formData
          });

          const ct = res.headers.get("content-type") || "";
          const payload = ct.includes("application/json")
            ? await res.json().catch(()=>null)
            : await res.text();

          if (res.status === 401) {
            alert("로그인이 필요합니다.");
            location.href = "/page/auth/login.php";
            return;
          }
          if (!res.ok) {
            console.error("[server/save]", payload);
            throw new Error((payload && payload.error) || "저장 실패");
          }

          closeModal();
          await loadCats();
        } catch (err) {
          console.error("[manage] save error:", err);
          alert("서버 오류가 발생했습니다.");
        }
      });
    }
  });
</script>

<?php include '../../common/footer.php'; ?>
