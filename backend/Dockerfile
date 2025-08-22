# backend/Dockerfile
FROM python:3.10-slim

WORKDIR /app

# requirements 설치
# requirements만 먼저 복사 → 의존성 캐시 유지
COPY backend/requirements.txt .
RUN apt-get update && apt-get install -y \
      build-essential libpq-dev curl postgresql-client \
    && pip install --no-cache-dir -r requirements.txt \
    && pip install openai httpx \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# 엔트리포인트 & 환경파일 복사
COPY backend/entrypoint.sh /app/entrypoint.sh
COPY backend/.env /app/.env
RUN chmod +x /app/entrypoint.sh

# ⚠️ backend 폴더만 복사해서 /app 루트에 코드 위치
COPY backend/ /app/

# 실행
CMD ["/app/entrypoint.sh"]

