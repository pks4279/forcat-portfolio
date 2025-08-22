# 📄 /var/www/backend/app/routes/schedule_routes.py

from flask import Blueprint, request, jsonify, current_app
from flask_jwt_extended import jwt_required, get_jwt_identity
from app.models.users import User
from app.models.schedule import Schedule
from app.extensions import db
from datetime import datetime

schedule_bp = Blueprint("schedule", __name__, url_prefix="/api/schedule")

# ✅ 일정 추가 (POST)
@schedule_bp.route("/add", methods=["POST"])
@jwt_required()
def add_schedule():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()
    if not user:
        return jsonify({"error": "인증된 사용자를 찾을 수 없습니다."}), 401

    try:
        data = request.get_json()
        cat_id = data.get("cat_id")
        title = data.get("title")
        schedule_type = data.get("type")
        date_str = data.get("date")

        if not all([cat_id, title, schedule_type, date_str]):
            return jsonify({"error": "필수 값(cat_id, title, type, date)을 모두 입력하세요."}), 400

        schedule_date = datetime.strptime(date_str, "%Y-%m-%d").date()

        new_schedule = Schedule(
            user_id=user.id,
            cat_id=cat_id,
            title=title,
            type=schedule_type,
            date=schedule_date
        )
        db.session.add(new_schedule)
        db.session.commit()

        return jsonify({"message": "일정이 저장되었습니다."}), 201

    except Exception as e:
        db.session.rollback()
        current_app.logger.error(f"[schedule/add error] {str(e)}")
        return jsonify({"error": "서버 오류", "detail": str(e)}), 500


# ✅ 내 일정 목록 조회 (GET)
@schedule_bp.route("/list", methods=["GET"])
@jwt_required()
def get_schedule_list():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()
    if not user:
        return jsonify({"error": "인증 실패"}), 401

    try:
        schedules = Schedule.query.filter_by(user_id=user.id).all()

        result = [
            {
                "id": s.id,
                "title": s.title,
                "date": s.date.strftime("%Y-%m-%d") if s.date else None,
                "type": s.type,
                "cat_id": s.cat_id
            }
            for s in schedules
        ]
        return jsonify(result), 200

    except Exception as e:
        current_app.logger.error(f"[schedule/list error] {str(e)}")
        return jsonify({"error": "서버 오류", "detail": str(e)}), 500


# ✅ 내 고양이 목록 조회 (GET)
@schedule_bp.route("/my-cats", methods=["GET"])
@jwt_required()
def get_my_cats():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()
    if not user:
        return jsonify({"error": "인증 실패"}), 401

    try:
        cats = user.cats  # User 모델에 관계(backref='cats') 필요
        result = [
            {
                "id": cat.id,
                "name": cat.name,
                "birth_date": cat.birth_date.strftime("%Y-%m-%d") if cat.birth_date else None
            }
            for cat in cats
        ]
        return jsonify(result), 200

    except Exception as e:
        current_app.logger.error(f"[schedule/my-cats error] {str(e)}")
        return jsonify({"error": "서버 오류", "detail": str(e)}), 500
