# 📌 backend/app/__init__.py
import os
from datetime import timedelta
from flask import Flask, jsonify, send_from_directory
from flask_cors import CORS
from dotenv import load_dotenv
from werkzeug.middleware.proxy_fix import ProxyFix
from flask_session import Session
import redis

from app.extensions import db, jwt, oauth, migrate
from app.config import Config

from app.routes.api_routes import api_bp
from app.routes.oauth_routes import oauth_bp
from app.routes.manage_cats import manage_bp
from app.routes.community_routes import community_bp
from app.routes.schedule_routes import schedule_bp
from app.routes.nearby import nearby_bp
from app.routes.chat import chat_bp

DOMAIN = "forcat.cloud"

# ✅ .env 로드
dotenv_path = os.path.join(os.path.dirname(os.path.dirname(__file__)), ".env")
load_dotenv(dotenv_path)

# ✅ 정적 경로
BASE_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
STATIC_DIR = os.path.join(BASE_DIR, "static")


def create_app():
    app = Flask(__name__, static_folder=STATIC_DIR, static_url_path="/static")

    # ✅ 프록시 신뢰 (Host/Proto)
    app.wsgi_app = ProxyFix(app.wsgi_app, x_for=1, x_proto=1, x_host=1)

    # ✅ CORS (운영 도메인만)
    CORS(app, supports_credentials=True, origins=["https://forcat.cloud"])

    # ✅ 기본 설정
    app.config.from_object(Config)
    app.secret_key = os.getenv("SECRET_KEY")

    # ✅ JWT (쿠키만 사용)
    app.config.update(
        JWT_SECRET_KEY=os.getenv("SECRET_KEY"),
        JWT_ACCESS_TOKEN_EXPIRES=timedelta(hours=3),
        JWT_TOKEN_LOCATION=["cookies"],
        JWT_ACCESS_COOKIE_NAME="access_token",
        JWT_COOKIE_CSRF_PROTECT=True,
        JWT_CSRF_METHODS={"POST", "PUT", "PATCH", "DELETE"},
        JWT_CSRF_HEADER_NAME="X-CSRF-TOKEN",
        JWT_ACCESS_COOKIE_PATH="/",
        JWT_REFRESH_COOKIE_PATH="/",
        JWT_ACCESS_CSRF_COOKIE_PATH="/",
        JWT_REFRESH_CSRF_COOKIE_PATH="/",
        JWT_COOKIE_SECURE=True,
        JWT_COOKIE_SAMESITE="None",
        JWT_COOKIE_DOMAIN=DOMAIN,
    )

    # ✅ 서버세션 (Redis) – 필요 시 사용
    app.config.update(
        SESSION_TYPE="redis",
        SESSION_REDIS=redis.from_url("redis://redis.my-devops-app.svc.cluster.local:6379/0"),
        SESSION_PERMANENT=False,
        SESSION_USE_SIGNER=True,
        SESSION_KEY_PREFIX="forcat:",
        SESSION_COOKIE_DOMAIN=DOMAIN,   # ← 도메인 일관화 (dot 제거)
        SESSION_COOKIE_SECURE=True,
        SESSION_COOKIE_SAMESITE="None",
    )
    Session(app)

    # 업로드 폴더 보장
    os.makedirs(app.config["UPLOAD_FOLDER"], exist_ok=True)

    # ✅ 확장 모듈 초기화
    db.init_app(app)
    jwt.init_app(app)
    oauth.init_app(app)
    migrate.init_app(app, db)

    # ✅ OAuth 클라이언트 등록
    oauth.register(
        name="google",
        client_id=os.getenv("GOOGLE_CLIENT_ID"),
        client_secret=os.getenv("GOOGLE_CLIENT_SECRET"),
        server_metadata_url="https://accounts.google.com/.well-known/openid-configuration",
        client_kwargs={"scope": "openid email profile"},
    )
    oauth.register(
        name="naver",
        client_id=os.getenv("NAVER_CLIENT_ID"),
        client_secret=os.getenv("NAVER_CLIENT_SECRET"),
        access_token_url="https://nid.naver.com/oauth2.0/token",
        authorize_url="https://nid.naver.com/oauth2.0/authorize",
        api_base_url="https://openapi.naver.com/v1/nid/",
        userinfo_endpoint="https://openapi.naver.com/v1/nid/me",
        client_kwargs={"scope": "name email"},
    )
    oauth.register(
        name="kakao",
        client_id=os.getenv("KAKAO_CLIENT_ID"),
        # client_secret=os.getenv("KAKAO_CLIENT_SECRET"),  # 콘솔에서 필수면 주석 해제
        access_token_url="https://kauth.kakao.com/oauth/token",
        authorize_url="https://kauth.kakao.com/oauth/authorize",
        api_base_url="https://kapi.kakao.com/v2/",
        client_kwargs={"scope": "account_email profile_nickname profile_image"},
    )

    # ✅ 블루프린트
    app.register_blueprint(nearby_bp)
    app.register_blueprint(api_bp)
    app.register_blueprint(oauth_bp)
    app.register_blueprint(community_bp, url_prefix="/api/community")
    app.register_blueprint(manage_bp, url_prefix="/api")
    app.register_blueprint(chat_bp)
    app.register_blueprint(schedule_bp)

    @app.route("/static/uploads/<path:filename>")
    def uploaded_file(filename):
        return send_from_directory(os.path.join(app.root_path, "static", "uploads"), filename)

    return app


# ✅ JWT 미인증 응답
@jwt.unauthorized_loader
def custom_missing_token_callback(reason):
    return jsonify({"logged_in": False, "error": "Unauthorized", "reason": reason}), 401
