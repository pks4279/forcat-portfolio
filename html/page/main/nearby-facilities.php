<?php
// 📄 /var/www/html/page/main/nearby-facilities.php
// 공통 헤더 (네비/메타/공통 CSS·JS)
include '../../common/header.php';
?>

<!-- 페이지 전용 CSS -->
<link rel="stylesheet" href="/static/css/nearby-facilities.css" />

<!-- ✅ Kakao Map SDK: 반드시 "JavaScript 키" 사용 (REST 키 아님) -->
<script src="https://dapi.kakao.com/v2/maps/sdk.js?appkey=2a7bb2f91c1e3a41433d405758583e45&libraries=services"></script>
<main>
  <div class="page-header">
    <h1>내 주변 냥 스팟 찾기 📍</h1>
    <p>호텔, 미용실, 병원 등 필요한 모든 곳을 찾아보세요 (with Kakao Map)</p>
  </div>

  <div class="finder-container">
    <!-- 내 위치로 찾기 -->
    <div class="find-btn-wrapper">
      <button id="findFacilitiesBtn" type="button">📍 내 위치로 스팟 찾기</button>
    </div>

    <!-- 카테고리 필터 -->
    <div class="filter-controls">
      <button class="filter-btn active" data-category="all"          type="button">전체</button>
      <button class="filter-btn"        data-category="동물 병원"   type="button">🏥 고양이 병원</button>
      <button class="filter-btn"        data-category="반려 호텔"   type="button">🏨 고양이 호텔</button>
      <button class="filter-btn"        data-category="고양이 카페"   type="button">☕ 고양이 카페</button>
      <button class="filter-btn"        data-category="애완용품" type="button">🛍 고양이 용품점</button>
    </div>
    
    <!-- 지도 + 결과 리스트 -->
    <div class="finder-layout">
      <div id="map" aria-label="지도 영역">
        버튼을 눌러 위치 정보를 허용하면<br />지도가 여기에 표시됩니다.
      </div>
      <div id="facilityList" aria-live="polite"></div>
    </div>
  </div>

  <noscript>
    <p style="margin-top:16px;color:#d33">⚠️ 이 페이지는 자바스크립트가 필요합니다. 브라우저 설정에서 JavaScript를 활성화하세요.</p>
  </noscript>
</main>

<!-- 페이지 전용 JS -->
<script src="/static/js/nearby-facilities.js"></script>
<!-- ⚠️ chatbot.js가 footer.php에서 이미 포함된다면 여기서는 추가하지 마세요. -->

<?php
// 공통 푸터 (전역 스크립트 포함 위치)
include '../../common/footer.php';
?>
