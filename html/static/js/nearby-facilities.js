(function () {
  const btnFind    = document.getElementById("findFacilitiesBtn");
  const mapEl      = document.getElementById("map");
  const listEl     = document.getElementById("facilityList");
  const filterBtns = Array.from(document.querySelectorAll(".filter-btn"));

  let map;
  let userMarker;
  let markers = [];
  let infoWindows = [];
  let currentCategory = "all";

  const FALLBACK_KEYWORDS = ["펫샵", "반려동물용품", "동물병원"];

  const CATEGORY_KEYWORDS = {
    "고양이병원":   ["동물병원"],
    "고양이용품점": ["펫샵","동물샵","반려동물용품","애견용품","펫용품","애완동물샵","반려동물샵","견생냥품"],
    "고양이호텔":   ["고양이 호텔","캣호텔","펫호텔","애견호텔"],
    "고양이카페":   ["고양이 카페","캣카페","펫카페","애견카페"],
  };

  const CATEGORY_ALIAS = {
    "전체": "all",
    "all": "all",
    "고양이 병원": "고양이병원",
    "고양이 호텔": "고양이호텔",
    "고양이 카페": "고양이카페",
    "고양이 용품점": "고양이용품점",
    "hospital": "고양이병원",
    "hotel": "고양이호텔",
    "cafe": "고양이카페",
    "shop": "고양이용품점",
  };

  const toRad = d => d * Math.PI / 180;
  const haversine = (lat1,lon1,lat2,lon2) => {
    const R = 6371000, dLat = toRad(lat2-lat1), dLon = toRad(lon2-lon1);
    const a = Math.sin(dLat/2)**2 + Math.cos(toRad(lat1))*Math.cos(toRad(lat2))*Math.sin(dLon/2)**2;
    return 2 * R * Math.asin(Math.sqrt(a));
  };
  const escapeHtml = s => (s || "").replace(/[&<>"']/g, m => (
    {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[m]
  ));
  const sleep = (ms) => new Promise(r => setTimeout(r, ms));
  function kmToDegLat(km) { return km / 111.0; }
  function kmToDegLng(km, latDeg) { return km / (111.0 * Math.max(0.000001, Math.cos(latDeg * Math.PI/180))); }
  function dedup(arr){
    const m = new Map();
    for (const p of arr) {
      const k = p.id || p.place_url || `${p.x},${p.y}`;
      if (!m.has(k)) m.set(k, p);
    }
    return [...m.values()];
  }
  function waitForKakao(cb, retries=30, interval=200){
    if (window.kakao && kakao.maps) return cb();
    if (retries <= 0) { mapEl.innerHTML = "카카오 지도 SDK 로드 실패"; return; }
    setTimeout(() => waitForKakao(cb, retries-1, interval), interval);
  }
  function normalizeCategory(raw) {
    const trimmed = (raw || "").toString().trim();
    return CATEGORY_ALIAS[trimmed] || CATEGORY_ALIAS[trimmed.replace(/\s+/g, "")] || trimmed.replace(/\s+/g, "");
  }

  waitForKakao(initMap);
  function initMap(){
    const center = new kakao.maps.LatLng(37.5662952, 126.9779451);
    map = new kakao.maps.Map(mapEl, { center, level: 5 });
    kakao.maps.event.addListener(map, "dragend", () => {
      const c = map.getCenter();
      searchNearby({ lat: c.getLat(), lng: c.getLng(), useGivenPos: true });
    });
    searchNearby({ lat: center.getLat(), lng: center.getLng(), useGivenPos: true });
  }

  btnFind?.addEventListener("click", () => {
    if (!navigator.geolocation) { alert("브라우저가 위치 정보를 지원하지 않습니다."); return; }
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        const lat = pos.coords.latitude, lng = pos.coords.longitude;
        const center = new kakao.maps.LatLng(lat, lng);
        map.setCenter(center); map.setLevel(3);
        if (userMarker) userMarker.setMap(null);
        userMarker = new kakao.maps.Marker({ map, position: center, title: "내 위치" });
        searchNearby({ lat, lng, useGivenPos: true });
      },
      () => {
        alert("위치 권한이 거부되었거나 가져올 수 없습니다.");
        const c = map.getCenter();
        searchNearby({ lat: c.getLat(), lng: c.getLng(), useGivenPos: true });
      },
      { enableHighAccuracy: true, timeout: 8000 }
    );
  });

  filterBtns.forEach(btn => {
    btn.addEventListener("click", () => {
      const raw = btn.getAttribute("data-category") || btn.textContent.trim();
      const c = normalizeCategory(raw);
      if (c === currentCategory) return;

      filterBtns.forEach(b => b.classList.remove("active"));
      btn.classList.add("active");
      currentCategory = c;

      const center = map.getCenter();
      searchNearby({ lat: center.getLat(), lng: center.getLng(), useGivenPos: true });
    });
  });

  async function searchNearby({ lat, lng, useGivenPos = false }) {
    try {
      if (!useGivenPos) {
        const pos = await getMyLocation();
        lat = pos.lat; lng = pos.lng;
        map.setCenter(new kakao.maps.LatLng(lat, lng));
      }

      const key = normalizeCategory(currentCategory);
      const selected = (key === "all")
        ? [
            ...CATEGORY_KEYWORDS["고양이병원"],
            ...CATEGORY_KEYWORDS["고양이용품점"],
            ...CATEGORY_KEYWORDS["고양이호텔"],
            ...CATEGORY_KEYWORDS["고양이카페"],
          ]
        : (CATEGORY_KEYWORDS[key] || ["동물병원"]);

      listEl.innerHTML = `<div class="facility-item">검색 중...</div>`;

      let combined = await fetchAllKeywordsAt(lat, lng, selected);

      if (!combined.length) {
        combined = await fetchAllKeywordsAt(lat, lng, FALLBACK_KEYWORDS);
        combined.forEach(d => d._fallback = true);
      }

      if (!combined.length) {
        const stepKm = 15, dLat = kmToDegLat(stepKm), dLng = kmToDegLng(stepKm, lat);
        const offsets = [-1, 0, 1];
        let grid = [];
        for (const oy of offsets) {
          for (const ox of offsets) {
            const glat = lat + oy * dLat, glng = lng + ox * dLng;
            const chunk = await fetchAllKeywordsAt(glat, glng, FALLBACK_KEYWORDS);
            grid = grid.concat(chunk);
            if (grid.length >= 20) break;
            await sleep(120);
          }
        }
        grid.forEach(d => d._fallback = true);
        combined = dedup(grid);
      }

      const base = map.getCenter(); const baseLat = base.getLat(), baseLng = base.getLng();
      combined.forEach(p => {
        const py = parseFloat(p.y), px = parseFloat(p.x);
        p._distance = (isFinite(py) && isFinite(px)) ? haversine(baseLat, baseLng, py, px) : Number.POSITIVE_INFINITY;
      });
      combined.sort((a,b) => a._distance - b._distance);

      renderMarkers(combined, baseLat, baseLng);
      renderList(combined);
    } catch (e) {
      console.error(e);
      listEl.innerHTML = `<div class="facility-item">검색 중 오류: ${escapeHtml(String(e.message || e))}</div>`;
    }
  }

  async function fetchAllKeywordsAt(lat, lng, keywords) {
    const settled = await Promise.allSettled(keywords.map(kw => fetchNearbyOnce(lat, lng, kw)));
    let out = [];
    for (const r of settled) if (r.status === "fulfilled" && Array.isArray(r.value)) out = out.concat(r.value);
    return dedup(out);
  }

  async function fetchNearbyOnce(lat, lng, keyword) {
    const isExact = /^[가-힣A-Za-z0-9]{2,12}$/.test(String(keyword).trim());

    let rectParam = "";
    if (window.kakao && map) {
      const b = map.getBounds(); const sw = b.getSouthWest(), ne = b.getNorthEast();
      rectParam = `${sw.getLng()},${sw.getLat()},${ne.getLng()},${ne.getLat()}`;
    }

    const tries = [];
    if (isExact) {

      tries.push({ use_rect: "0", radius: 4000 });
      tries.push({ use_rect: "0", radius: 10000 });
      tries.push({ use_rect: "0", radius: 20000 });
      tries.push({ use_rect: "1", radius: 20000, rect: rectParam });
    } else {

      tries.push({ use_rect: "1", radius: 20000, rect: rectParam });
      tries.push({ use_rect: "0", radius: 10000 });
      tries.push({ use_rect: "0", radius: 20000 });
    }

    for (const t of tries) {
      const params = new URLSearchParams({
        lat: String(lat), lng: String(lng),
        category: String(keyword),
        radius: String(t.radius),
        max_pages: "30",
        use_rect: t.use_rect
      });
      if (t.rect) params.set("rect", t.rect);
      const NEARBY_API = "/api/nearby/";
      const res = await fetch(`${NEARBY_API}?${params.toString()}`, {
        method: "GET", credentials: "include", cache: "no-store"
      });
      if (!res.ok) continue;
      const data = await res.json();
      const docs = Array.isArray(data.documents) ? data.documents : [];
      if (docs.length) return docs;
      await sleep(80);
    }
    return [];
  }


  function renderMarkers(places, baseLat, baseLng){
    markers.forEach(m => m.setMap(null)); markers = [];
    infoWindows.forEach(iw => iw.close()); infoWindows = [];

    const bounds = new kakao.maps.LatLngBounds();
    if (isFinite(baseLat) && isFinite(baseLng)) bounds.extend(new kakao.maps.LatLng(baseLat, baseLng));

    places.forEach((p, idx) => {
      const lat = parseFloat(p.y), lng = parseFloat(p.x);
      if (!isFinite(lat) || !isFinite(lng)) return;
      const pos = new kakao.maps.LatLng(lat, lng);
      const marker = new kakao.maps.Marker({ map, position: pos, clickable: true });
      const iw = new kakao.maps.InfoWindow({
        content: `
          <div style="padding:6px 10px;max-width:240px;">
            <strong>${escapeHtml(p.place_name || "")}</strong><br/>
            ${escapeHtml(p.road_address_name || p.address_name || "")}<br/>
            <a href="${p.place_url}" target="_blank" rel="noopener">카카오맵에서 보기</a>
          </div>`
      });
      kakao.maps.event.addListener(marker, "click", () => { infoWindows.forEach(x => x.close()); iw.open(map, marker); });
      marker.setMap(map); markers.push(marker); infoWindows.push(iw); bounds.extend(pos);
    });

    if (places.length) map.setBounds(bounds);
  }

  function renderList(places){
    if (!places.length){
      listEl.innerHTML = "<p>검색 결과가 없습니다.</p>";
      return;
    }
    listEl.innerHTML = places.map((p, idx) => `
      <div class="facility-item" data-index="${idx}">
        <div class="facility-name">
          ${escapeHtml(p.place_name || "")}
          ${Number.isFinite(p._distance) ? `<span class="facility-distance">${(p._distance/1000).toFixed(2)} km</span>` : ""}
          ${p._fallback ? `<span style="margin-left:8px;padding:2px 6px;border:1px solid #f59e0b;border-radius:10px;font-size:12px;color:#f59e0b;">고정</span>` : ""}
        </div>
        <div class="facility-address">${escapeHtml(p.road_address_name || p.address_name || "")}</div>
        ${p.phone ? `<div class="facility-address">☎ ${escapeHtml(p.phone)}</div>` : ""}
        <div style="margin-top:6px;"><a href="${p.place_url}" target="_blank" rel="noopener">카카오맵에서 보기</a></div>
      </div>
    `).join("");

    listEl.querySelectorAll(".facility-item").forEach((card, idx) => {
      const marker = markers[idx], iw = infoWindows[idx];
      if (!marker || !iw) return;
      card.addEventListener("mouseenter", () => kakao.maps.event.trigger(marker, "mouseover"));
      card.addEventListener("mouseleave", () => kakao.maps.event.trigger(marker, "mouseout"));
      card.addEventListener("click", () => { map.panTo(marker.getPosition()); infoWindows.forEach(x => x.close()); iw.open(map, marker); });
    });
  }

  // ===== 위치 =====
  function getMyLocation() {
    return new Promise((resolve, reject) => {
      if (!navigator.geolocation) return reject(new Error("브라우저가 위치 정보를 지원하지 않습니다."));
      navigator.geolocation.getCurrentPosition(
        (pos) => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude }),
        () => reject(new Error("위치 권한이 거부되었거나 가져올 수 없습니다.")),
        { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 }
      );
    });
  }
})();