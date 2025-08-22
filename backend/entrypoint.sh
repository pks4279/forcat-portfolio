#!/bin/bash
# .env 환경변수 로드
set -o allexport
source /app/.env
set +o allexport

# Gunicorn 실행 (stdout, stderr 캡처)
exec gunicorn -b 0.0.0.0:5000 "app:create_app()" \
    --log-level debug \
    --capture-output
