# backend/app/config.py
import os
print("✅ Loaded DB URI:", os.getenv("SQLALCHEMY_DATABASE_URI"))

import urllib.parse
from dotenv import load_dotenv

load_dotenv()

print("✅ POSTGRES_USER:", os.getenv("POSTGRES_USER"))
print("✅ POSTGRES_PASSWORD:", os.getenv("POSTGRES_PASSWORD"))
print("✅ POSTGRES_HOST:", os.getenv("POSTGRES_HOST"))
print("✅ POSTGRES_PORT:", os.getenv("POSTGRES_PORT"))
print("✅ POSTGRES_DB:", os.getenv("POSTGRES_DB"))

# 비밀번호 특수문자 인코딩 처리 (예: @ -> %40)
encoded_password = urllib.parse.quote_plus(os.getenv("POSTGRES_PASSWORD"))

class Config:
    SQLALCHEMY_DATABASE_URI = (
        f"postgresql://{os.getenv('POSTGRES_USER')}:{encoded_password}"
        f"@{os.getenv('POSTGRES_HOST')}:{os.getenv('POSTGRES_PORT')}/{os.getenv('POSTGRES_DB')}"
    )
    SQLALCHEMY_TRACK_MODIFICATIONS = False


    SECRET_KEY = os.getenv("SECRET_KEY", "default-secret-key")
    print("✅ DB URI (from Config class):", SQLALCHEMY_DATABASE_URI)

    JWT_SECRET_KEY = os.getenv("SECRET_KEY")
    JWT_TOKEN_LOCATION = ["cookies"]
    JWT_COOKIE_SECURE = False  # ✅ 개발 시 False, HTTPS 환경은 True
    JWT_ACCESS_COOKIE_NAME = "access_token"
    JWT_COOKIE_CSRF_PROTECT = False  # 개발 중이면 CSRF 생략 가능

    # ✅ 업로드 경로 추가
    UPLOAD_FOLDER = os.getenv("UPLOAD_FOLDER", "/app/uploads")
    MAX_CONTENT_LENGTH = 32 * 1024 * 1024  # (선택) 16MB 제한