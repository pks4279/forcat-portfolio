# 📄 app/routes/nearby.py
from flask import Blueprint, request, jsonify
import httpx, os, time

nearby_bp = Blueprint("nearby", __name__, url_prefix="/api/nearby")

def _get_kakao_key():
    # .env에 따옴표/개행 들어간 경우 방지
    key = (os.getenv("KAKAO_REST_API_KEY") or "").strip().strip("'").strip('"')
    return key

@nearby_bp.route("/", methods=["GET"], strict_slashes=False)
def search_nearby():
    KAKAO_REST_API_KEY = _get_kakao_key()
    if not KAKAO_REST_API_KEY:
        return jsonify({"error": "KAKAO_REST_API_KEY is not set"}), 500

    lat = request.args.get("lat")
    lng = request.args.get("lng")
    keyword = request.args.get("category", "동물병원")
    rect = request.args.get("rect")
    radius = max(100, min(int(request.args.get("radius", 1000)), 3000))
    size = min(int(request.args.get("size", 15)), 15)
    max_pages = max(1, min(int(request.args.get("max_pages", 10)), 45))
    use_rect = request.args.get("use_rect", "1")
    debug = request.args.get("debug") == "1"

    headers = {"Authorization": f"KakaoAK {KAKAO_REST_API_KEY}"}
    url = "https://dapi.kakao.com/v2/local/search/keyword.json"

    def fetch_page(page: int):
        params = {"query": keyword, "size": size, "page": page, "sort": "distance"}
        if rect and use_rect != "0":
            params["rect"] = rect
        else:
            if not lat or not lng:
                return {"documents": [], "meta": {"is_end": True}}
            params["x"] = lng
            params["y"] = lat
            params["radius"] = radius

        r = httpx.get(url, headers=headers, params=params, timeout=5.0)
        r.raise_for_status()
        return r.json()

    try:
        all_docs, seen = [], set()
        for p in range(1, max_pages + 1):
            data = fetch_page(p)
            docs = data.get("documents", [])
            for d in docs:
                pid = d.get("id") or f"{d.get('x')},{d.get('y')}"
                if pid not in seen:
                    seen.add(pid)
                    all_docs.append(d)
            if (data.get("meta") or {}).get("is_end") or not docs:
                break
            time.sleep(0.08)

        resp = {"documents": all_docs, "meta": {"count": len(all_docs)}}
        if debug:
            resp["debug"] = {
                "key_prefix": _get_kakao_key()[:6] + "...",  # 마스킹
                "used_rect": bool(rect and use_rect != "0"),
                "query": keyword, "radius": radius, "size": size
            }
        return jsonify(resp), 200

    except httpx.HTTPStatusError as e:
        # ✅ 카카오가 돌려준 바디/코드 그대로 보여줘서 즉시 원인 파악
        detail = ""
        try:
            detail = e.response.text
        except Exception:
            pass
        return jsonify({
            "error": "Upstream error (Kakao)",
            "status": e.response.status_code,
            "hint": "REST 키/앱 설정/권한을 확인하세요",
            "detail": detail[:500],  # 너무 길면 잘라냄
        }), e.response.status_code
    except httpx.TimeoutException:
        return jsonify({"error": "Upstream timeout"}), 504
    except Exception as e:
        return jsonify({"error": str(e)}), 500

# 🔎 내부 헬스체크: 키/통신 확인용
@nearby_bp.route("/health", methods=["GET"])
def nearby_health():
    key = _get_kakao_key()
    ok = bool(key)
    return jsonify({
        "kakao_key_present": ok,
        "kakao_key_prefix": (key[:6] + "...") if ok else None
    }), 200
