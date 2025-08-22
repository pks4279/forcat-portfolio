# ✅ backend/app/routes/oauth_routes.py (OAuth 전용 처리 라우트)

from flask import Blueprint, request, jsonify, url_for, redirect
from flask_jwt_extended import create_access_token, set_access_cookies
from app.extensions import db, oauth
from app.models.users import User
import logging

oauth_bp = Blueprint('oauth', __name__, url_prefix="/auth")
log = logging.getLogger(__name__)

# ✅ OAuth 로그인 시작
@oauth_bp.route("/<provider>")
def oauth_login(provider):
    if provider not in ['google', 'naver', 'kakao']:
        return jsonify({"error": "지원되지 않는 로그인 방식입니다."}), 400

    # 🔁 하드코딩 제거 → 외부 URL을 안전하게 생성
    client = oauth.create_client(provider)
    cb = url_for(f"oauth.{provider}_callback", _external=True, _scheme="https")
    log.info(f"[OAUTH] provider={provider} cb={cb} ua={request.headers.get('User-Agent')}")
    return client.authorize_redirect(cb)

# ✅ Google 콜백
@oauth_bp.route("/google/callback")
def google_callback():
    token = oauth.google.authorize_access_token()
    resp = oauth.google.get('https://openidconnect.googleapis.com/v1/userinfo')
    user_info = resp.json()
    return handle_user_login(user_info["email"], "google", user_info.get("name"))

# ✅ Naver 콜백
@oauth_bp.route("/naver/callback")
def naver_callback():
    token = oauth.naver.authorize_access_token()
    user_info = oauth.naver.get('me').json().get('response')
    return handle_user_login(user_info["email"], "naver", user_info.get("nickname"))

# ✅ Kakao 콜백
@oauth_bp.route("/kakao/callback")
def kakao_callback():
    token = oauth.kakao.authorize_access_token()
    resp = oauth.kakao.get("user/me")
    data = resp.json()
    kakao_account = data.get("kakao_account", {})
    email = kakao_account.get("email") or f'kakao_{data.get("id")}'
    nickname = (kakao_account.get("profile") or {}).get("nickname")
    return handle_user_login(email, "kakao", nickname)

# ✅ OAuth 로그인 처리 공통 함수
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
    response = redirect("https://forcat.cloud/index.php")
    set_access_cookies(response, access_token)
    return response

# ✅ 로그인 실패 메시지 반환
@oauth_bp.route("/login_failed")
def login_failed():
    provider = request.args.get("provider", "알 수 없음")
    return jsonify({"error": f"Invalid provider: {provider}"})
