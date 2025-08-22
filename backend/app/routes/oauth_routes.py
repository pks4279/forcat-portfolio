# ✅ backend/app/routes/oauth_routes.py
from flask import Blueprint, request, jsonify, url_for, redirect
from flask_jwt_extended import create_access_token, set_access_cookies
from app.extensions import db, oauth
from app.models.users import User
import logging

oauth_bp = Blueprint("oauth", __name__, url_prefix="/auth")
log = logging.getLogger(__name__)

PROVIDERS = {"google", "naver", "kakao"}

def _redirect_failed(provider: str, reason: str):
    # 서버 로그는 상세, 클라이언트 응답은 단순
    log.error("[OAUTH][%s] %s", provider.upper(), reason)
    return redirect(url_for("oauth.login_failed", provider=provider, _scheme="https", _external=True))

# ✅ OAuth 로그인 시작
@oauth_bp.route("/<provider>")
def oauth_login(provider):
    if provider not in PROVIDERS:
        return jsonify({"error": "지원되지 않는 로그인 방식입니다."}), 400
    client = oauth.create_client(provider)
    if not client:
        return jsonify({"error": f"클라이언트 생성 실패: {provider}"}), 400

    cb = url_for(f"oauth.{provider}_callback", _external=True, _scheme="https")
    log.info("[OAUTH] start provider=%s cb=%s ua=%s", provider, cb, request.headers.get("User-Agent"))
    return client.authorize_redirect(cb)

# ✅ Google 콜백
@oauth_bp.route("/google/callback")
def google_callback():
    provider = "google"
    try:
        token = oauth.google.authorize_access_token()
    except Exception as e:
        return _redirect_failed(provider, f"token exchange failed: {e}")

    resp = oauth.google.get("https://openidconnect.googleapis.com/v1/userinfo")
    if resp.status_code != 200:
        return _redirect_failed(provider, f"userinfo failed: {resp.status_code} {resp.text}")

    ui = resp.json() or {}
    email = ui.get("email")
    nickname = ui.get("name") or "google"
    if not email:
        return _redirect_failed(provider, "email not granted")

    return handle_user_login(email, provider, nickname)

# ✅ Naver 콜백
@oauth_bp.route("/naver/callback")
def naver_callback():
    provider = "naver"
    try:
        token = oauth.naver.authorize_access_token()
    except Exception as e:
        return _redirect_failed(provider, f"token exchange failed: {e}")

    resp = oauth.naver.get("me")  # api_base_url + 'me' => https://openapi.naver.com/v1/nid/me
    if resp.status_code != 200:
        return _redirect_failed(provider, f"userinfo failed: {resp.status_code} {resp.text}")

    data = (resp.json() or {}).get("response") or {}
    email = data.get("email")
    nickname = data.get("nickname") or "naver"
    if not email:
        return _redirect_failed(provider, "email not granted")

    return handle_user_login(email, provider, nickname)

# ✅ Kakao 콜백
@oauth_bp.route("/kakao/callback")
def kakao_callback():
    provider = "kakao"
    try:
        token = oauth.kakao.authorize_access_token()
    except Exception as e:
        return _redirect_failed(provider, f"token exchange failed: {e}")

    # api_base_url = https://kapi.kakao.com/v2/ 로 등록되어 있으므로 'user/me' 호출
    resp = oauth.kakao.get("user/me")
    if resp.status_code != 200:
        return _redirect_failed(provider, f"userinfo failed: {resp.status_code} {resp.text}")

    data = resp.json() or {}
    acc = data.get("kakao_account") or {}
    # 이메일 미동의/미제공 대비: id 기반 가짜 이메일 생성(유니크 키 유지 목적)
    email = acc.get("email")
    if not email:
        kid = data.get("id")
        email = f"kakao_{kid}@kakao.local" if kid else None
    # 닉네임은 v2(profile.nickname) 우선, 없으면 properties.nickname(레거시) 폴백
    profile = acc.get("profile") or {}
    nickname = profile.get("nickname") or (data.get("properties") or {}).get("nickname") or "kakao"

    if not email:
        return _redirect_failed(provider, "email/id not available")

    return handle_user_login(email, provider, nickname)

# ✅ 공통 로그인 처리
def handle_user_login(email, provider, nickname):
    if not email:
        return jsonify({"error": "이메일 정보를 가져올 수 없습니다."}), 400

    user = User.query.filter_by(email=email).first()
    if user:
        if user.provider != provider:
            return jsonify({"error": f"이미 {user.provider} 계정으로 가입된 이메일입니다."}), 400
    else:
        user = User(email=email, provider=provider, nickname=nickname or provider)
        db.session.add(user)
        db.session.commit()

    access_token = create_access_token(identity=user.email)
    resp = redirect("https://forcat.cloud/index.php")
    set_access_cookies(resp, access_token)  # Flask-JWT-Extended 설정값을 따름
    return resp

# ✅ 실패 응답(클라이언트에는 단순 메시지)
@oauth_bp.route("/login_failed")
def login_failed():
    provider = request.args.get("provider", "unknown")
    return jsonify({"error": f"Invalid provider: {provider}"}), 200
