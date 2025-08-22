from app.models.users import User
from app.models.cats import Cat
from app.extensions import db
from datetime import datetime
from flask import jsonify, current_app
import os
from werkzeug.utils import secure_filename

def _cat_to_dict(cat: Cat):
    return {
        "id": cat.id,
        "name": cat.name,
        "birth_date": cat.birth_date.isoformat() if cat.birth_date else None,
        "breed": cat.breed,
        "gender": getattr(cat, "gender", None),
        "weight": float(cat.weight) if cat.weight is not None else None,
        "profile_image": cat.profile_image,
    }

def get_cats_by_email(email: str):
    user = User.query.filter_by(email=email).first()
    if not user:
        # 프론트는 배열을 기대하므로, 에러 대신 빈 배열을 돌려도 됨.
        # 필요하면 아래 한 줄을 주석 해제하여 404를 주도록 변경하세요.
        # return jsonify({"error": "유저를 찾을 수 없습니다."}), 404
        return jsonify([])

    cats = Cat.query.filter_by(user_id=user.id).order_by(Cat.id.desc()).all()
    return jsonify([_cat_to_dict(c) for c in cats])  # ✅ 배열로 반환!

def add_cat_for_user(email: str, form, file):
    user = User.query.filter_by(email=email).first()
    if not user:
        return jsonify({"error": "유저를 찾을 수 없습니다."}), 404

    # 이름은 필수로 받는게 안전
    name = (form.get("name") or "").strip()
    if not name:
        return jsonify({"error": "이름은 필수입니다."}), 400

    # 생일 파싱
    birth_date_val = form.get("birth_date")
    if birth_date_val:
        try:
            birth_date = datetime.strptime(birth_date_val, "%Y-%m-%d").date()
        except ValueError:
            return jsonify({"error": "생일 형식이 잘못되었습니다. YYYY-MM-DD 형식이어야 합니다."}), 400
    else:
        birth_date = None

    # 몸무게 파싱
    weight_val = form.get("weight")
    try:
        weight = float(weight_val) if (weight_val is not None and weight_val != "") else None
    except ValueError:
        return jsonify({"error": "몸무게 형식이 잘못되었습니다."}), 400

    # 기본 이미지
    profile_image = "/static/img/default-cat.png"

    # 파일 업로드
    if file and getattr(file, "filename", ""):
        ext = os.path.splitext(file.filename)[1].lower()
        safe_username = email.split("@")[0].replace(".", "").replace("_", "")
        timestamp = datetime.now().strftime("%Y%m%d_%H%M%S")
        filename = f"manage_{safe_username}_{timestamp}{ext}"
        safe_filename = secure_filename(filename)

        upload_dir = current_app.config["UPLOAD_FOLDER"]  # ✅ __init__.py에서 지정
        os.makedirs(upload_dir, exist_ok=True)
        file_path = os.path.join(upload_dir, safe_filename)
        file.save(file_path)

        # DB엔 /static/uploads/... 로 저장 → 프론트가 그대로 접근 가능
        profile_image = f"/static/uploads/{safe_filename}"

    new_cat = Cat(
        user_id=user.id,
        name=name,
        birth_date=birth_date,
        breed=form.get("breed"),
        gender=form.get("gender"),
        weight=weight,
        profile_image=profile_image,
    )
    db.session.add(new_cat)
    db.session.commit()

    # 저장 후에도 프론트는 즉시 목록을 다시 불러오므로 간단한 OK만 반환
    return jsonify({"ok": True, "id": new_cat.id})
