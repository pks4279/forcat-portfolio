# 📌 backend/app/config.py
import os
import urllib.parse
from dotenv import load_dotenv

load_dotenv()

# 비밀번호 특수문자 인코딩
encoded_password = urllib.parse.quote_plus(os.getenv("POSTGRES_PASSWORD", ""))

class Config:
    SQLALCHEMY_DATABASE_URI = (
        f"postgresql://{os.getenv('POSTGRES_USER')}:{encoded_password}"
        f"@{os.getenv('POSTGRES_HOST')}:{os.getenv('POSTGRES_PORT')}/{os.getenv('POSTGRES_DB')}"
    )
    SQLALCHEMY_TRACK_MODIFICATIONS = False

    # Flask secret
    SECRET_KEY = os.getenv("SECRET_KEY", "change-me")

    # 업로드 설정
    UPLOAD_FOLDER = os.getenv("UPLOAD_FOLDER", "/app/uploads")
    MAX_CONTENT_LENGTH = 32 * 1024 * 1024
