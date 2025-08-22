# backend/app/__init__.py

import os
from datetime import timedelta
from flask import Flask, jsonify, request
from app.extensions import db, jwt, oauth, migrate
from app.config import Config
from app.models.cats import Cat
from authlib.integrations.flask_client import OAuth
from flask_cors import CORS
from dotenv import load_dotenv
from flask import send_from_directory
from .health import health_bp
from werkzeug.middleware.proxy_fix import ProxyFix
from flask_session import Session
import redis

from app.routes.api_routes import api_bp
from app.routes.oauth_routes import oauth_bp
from app.routes.manage_cats import manage_bp
from app.routes.community_routes import community_bp
from app.routes.schedule_routes import schedule_bp
from app.routes.nearby import nearby_bp
from app.routes.chat import chat_bp


# ✅ .env 로드
dotenv_path = os.path.join(os.path.dirname(os.path.dirname(__file__)), '.env')
load_dotenv(dotenv_path)

# ✅ 경로 설정 (static만 유지)
BASE_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
#STATIC_DIR = os.path.join(BASE_DIR, "app", "static")
STATIC_DIR = os.path.join(BASE_DIR, "static")
def create_app():
    app = Flask(
        __name__,
        static_folder=STATIC_DIR,
        static_url_path="/static",
    )
    CORS(app, supports_credentials=True, origins=[
        "http://localhost:30333",
        "http://127.0.0.1:30333",
        "http://10.0.1.72:30333",
        "http://forcat.cloud",
        "https://forcat.cloud",
    ])
    # ✅ 설정
    app.secret_key = os.getenv("SECRET_KEY")
    app.config.from_object(Config)

    app.config['JWT_SECRET_KEY'] = os.getenv("SECRET_KEY")
    app.config["JWT_ACCESS_TOKEN_EXPIRES"] = timedelta(hours=3)

    # JWT를 쿠키로만 사용
    app.config["JWT_TOKEN_LOCATION"] = ["cookies"]
    app.config["JWT_ACCESS_COOKIE_NAME"] = "access_token"

    # ✅ HTTPS + OAuth 대응
    app.config["JWT_COOKIE_SECURE"] = True
    app.config["JWT_COOKIE_SAMESITE"] = "None"
    app.config["JWT_COOKIE_CSRF_PROTECT"] = True
    app.config["JWT_COOKIE_DOMAIN"]=".forcat.cloud"
    app.config["JWT_CSRF_METHODS"] = {"POST", "PUT", "PATCH", "DELETE"}


    # 세션 쿠키 (redis)
    app.config.update(
        SESSION_TYPE="redis",
        SESSION_REDIS=redis.from_url(
            "redis://redis.my-devops-app.svc.cluster.local:6379/0"
        ),
        SESSION_PERMANENT=False,
        SESSION_USE_SIGNER=True,
        SESSION_KEY_PREFIX="forcat:",
        SESSION_COOKIE_DOMAIN=".forcat.cloud",
        SESSION_COOKIE_SECURE=True,
        SESSION_COOKIE_SAMESITE="None",
    )

    # Proxy 헤더 신뢰
    app.wsgi_app = ProxyFix(app.wsgi_app, x_for=1, x_proto=1, x_host=1)
    os.makedirs(app.config["UPLOAD_FOLDER"], exist_ok=True)


    # ✅ 확장 모듈 초기화
    db.init_app(app)
    jwt.init_app(app)
    oauth.init_app(app)
    migrate.init_app(app, db)

    # ✅ OAuth 등록 
    oauth.register(
        name='google',
        client_id=os.getenv("GOOGLE_CLIENT_ID"),
        client_secret=os.getenv("GOOGLE_CLIENT_SECRET"),
        server_metadata_url='https://accounts.google.com/.well-known/openid-configuration',
        client_kwargs={'scope': 'openid email profile'},
    )
    oauth.register(
        name='naver',
        client_id=os.getenv("NAVER_CLIENT_ID"),
        client_secret=os.getenv("NAVER_CLIENT_SECRET"),
        access_token_url='https://nid.naver.com/oauth2.0/token',
        authorize_url='https://nid.naver.com/oauth2.0/authorize',
        api_base_url='https://openapi.naver.com/v1/nid/',
        userinfo_endpoint='https://openapi.naver.com/v1/nid/me',
        client_kwargs={'scope': 'name email'}
    )
    oauth.register(
        name='kakao',
        client_id=os.getenv("KAKAO_CLIENT_ID"),
        client_secret=os.getenv("KAKAO_CLIENT_SECRET"),
        access_token_url='https://kauth.kakao.com/oauth/token',
        authorize_url='https://kauth.kakao.com/oauth/authorize',
        api_base_url='https://kapi.kakao.com/v2/user/',
        userinfo_endpoint='me',
        client_kwargs={'scope': 'account_email profile_nickname profile_image'}
    )

    # ✅ 블루프린트 등록
    app.register_blueprint(nearby_bp)
    app.register_blueprint(api_bp)
    app.register_blueprint(oauth_bp)
    app.register_blueprint(community_bp, url_prefix="/api/community")
    app.register_blueprint(manage_bp, url_prefix="/api")
    app.register_blueprint(chat_bp)
    app.register_blueprint(schedule_bp)

    @app.route('/static/uploads/<path:filename>')
    def uploaded_file(filename):
        return send_from_directory(os.path.join(app.root_path, 'static', 'uploads'), filename)

    return app


# ✅ JWT 미인증 응답 커스터마이징
@jwt.unauthorized_loader
def custom_missing_token_callback(reason):
    print(f"❌ [unauthorized_loader] 호출됨. reason: {reason}")
    return jsonify({
        "logged_in": False,
        "error": "Unauthorized",
        "reason": reason
    }), 401

