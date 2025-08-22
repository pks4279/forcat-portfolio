# backend/app/routes/manage_cats.py
from __future__ import annotations

import os
from pathlib import Path
from datetime import datetime

from flask import Blueprint, request, jsonify, current_app
from flask_jwt_extended import jwt_required, get_jwt_identity
from werkzeug.utils import secure_filename

from app.extensions import db
from app.models.cats import Cat
from app.models.users import User

manage_bp = Blueprint("manage", __name__)

# --------- 내부 유틸 ---------
ALLOWED_EXTS = {".jpg", ".jpeg", ".png", ".gif", ".webp"}

def _static_root() -> Path:
    """Flask의 /static 실제 디렉터리 경로"""
    return Path(current_app.static_folder)  # 예: /app/static

def _uploads_root() -> Path:
    """업로드 루트 경로(/app/static/uploads). config에 없으면 기본값 세팅"""
    up = current_app.config.get("UPLOAD_FOLDER")
    if not up:
        up = str(_static_root() / "uploads")
        current_app.config["UPLOAD_FOLDER"] = up
    return Path(up)

def _web_to_fs(web_path: str) -> Path | None:
    """'/static/...'을 파일시스템 경로로 변환"""
    if not web_path or not web_path.startswith("/static/"):
        return None
    rel = web_path[len("/static/") :].lstrip("/")           # 'uploads/2025/08/19/xx.jpg'
    return _static_root() / rel

def _build_safe_filename(email: str, orig_name: str) -> str:
    base, ext = os.path.splitext(orig_name)
    ext = ext.lower()
    if ext not in ALLOWED_EXTS:
        ext = ".jpg"  # 확장자 없거나 비허용이면 기본 jpg
    user = email.split("@")[0].replace(".", "").replace("_", "")
    ts = datetime.now().strftime("%Y%m%d_%H%M%S")
    return secure_filename(f"manage_{user}_{ts}{ext}")

def _save_upload_and_get_webpath(email: str, file_storage) -> str:
    """
    파일 저장 후 브라우저용 경로('/static/uploads/...') 반환
    저장 위치: /app/static/uploads/YYYY/MM/DD/<파일>
    """
    safe_name = _build_safe_filename(email, file_storage.filename)
    subdir = datetime.now().strftime("%Y/%m/%d")
    save_dir = _uploads_root() / subdir
    save_dir.mkdir(parents=True, exist_ok=True)
    file_storage.save(save_dir / safe_name)
    return f"/static/uploads/{subdir}/{safe_name}"

def _get_user_or_404(email: str):
    user = User.query.filter_by(email=email).first()
    if not user:
        return None, (jsonify({"error": "User not found"}), 404)
    return user, None

def _cat_to_dict(cat: Cat) -> dict:
    return {
        "id": cat.id,
        "name": cat.name,
        "breed": cat.breed,
        "gender": cat.gender,
        "weight": cat.weight,
        "birth_date": cat.birth_date.strftime("%Y-%m-%d") if cat.birth_date else None,
        "profile_image": cat.profile_image or "",  # 항상 웹경로 또는 빈 문자열
    }

# --------- 라우트 ---------

@manage_bp.route("/manage-cats", methods=["GET"])
@jwt_required()
def manage_cats():
    """
    사용자의 고양이 목록을 반환.
    프론트가 배열/객체 모두 처리하므로 여기선 '배열'로 반환.
    """
    email = get_jwt_identity()
    user, err = _get_user_or_404(email)
    if err:
        return err

    cats = Cat.query.filter_by(user_id=user.id).order_by(Cat.id.desc()).all()
    return jsonify([_cat_to_dict(c) for c in cats])


@manage_bp.route("/add-cat", methods=["POST"])
@jwt_required()
def add_cat():
    email = get_jwt_identity()
    user, err = _get_user_or_404(email)
    if err:
        return err

    f = request.form
    file = request.files.get("profile_image_file")

    # 필드 파싱
    name = f.get("name")
    breed = f.get("breed")
    gender = f.get("gender")
    weight = float(f.get("weight")) if f.get("weight") else None
    try:
        birth_date = (
            datetime.strptime(f.get("birth_date"), "%Y-%m-%d")
            if f.get("birth_date")
            else None
        )
    except ValueError:
        return jsonify({"error": "생일 형식이 잘못되었습니다. YYYY-MM-DD"}), 400

    profile_web = None
    if file and file.filename:
        profile_web = _save_upload_and_get_webpath(email, file)

    cat = Cat(
        user_id=user.id,
        name=name,
        breed=breed,
        gender=gender,
        weight=weight,
        birth_date=birth_date,
        profile_image=profile_web,  # ✅ 항상 웹 경로 저장
    )
    db.session.add(cat)
    db.session.commit()
    return jsonify({"ok": True, "cat": _cat_to_dict(cat)}), 201


@manage_bp.route("/edit-cat", methods=["POST"])
@jwt_required()
def edit_cat():
    email = get_jwt_identity()
    user, err = _get_user_or_404(email)
    if err:
        return err

    f = request.form
    file = request.files.get("profile_image_file")

    cat_id = f.get("cat_id")
    if not cat_id:
        return jsonify({"error": "cat_id is required"}), 400

    cat = Cat.query.filter_by(id=cat_id, user_id=user.id).first()
    if not cat:
        return jsonify({"error": "Cat not found"}), 404

    # 값 업데이트
    cat.name = f.get("name")
    cat.breed = f.get("breed")
    cat.gender = f.get("gender")
    cat.weight = float(f.get("weight")) if f.get("weight") else None
    try:
        cat.birth_date = (
            datetime.strptime(f.get("birth_date"), "%Y-%m-%d")
            if f.get("birth_date")
            else None
        )
    except ValueError:
        return jsonify({"error": "생일 형식이 잘못되었습니다. YYYY-MM-DD"}), 400

    # 새 파일이 오면 교체
    if file and file.filename:
        # 기존 파일 정리(있으면)
        old_web = cat.profile_image or ""
        old_fs = _web_to_fs(old_web)
        try:
            if old_fs and old_fs.is_file():
                old_fs.unlink()
        except Exception:
            pass

        # 새 파일 저장
        cat.profile_image = _save_upload_and_get_webpath(email, file)

    db.session.commit()
    return jsonify({"ok": True, "message": "고양이 정보가 수정되었습니다.", "cat": _cat_to_dict(cat)})


@manage_bp.route("/delete-cat", methods=["POST"])
@jwt_required()
def delete_cat():
    email = get_jwt_identity()
    user, err = _get_user_or_404(email)
    if err:
        return err

    cat_id = (request.form.get("cat_id") or (request.json and request.json.get("cat_id")))
    if not cat_id:
        return jsonify({"error": "cat_id is required"}), 400

    cat = Cat.query.filter_by(id=cat_id, user_id=user.id).first()
    if not cat:
        return jsonify({"error": "Cat not found"}), 404

    # 파일 삭제 (웹 경로 → FS 경로로 변환)
    try:
        fs_path = _web_to_fs(cat.profile_image or "")
        if fs_path and fs_path.is_file():
            fs_path.unlink()
    except Exception:
        pass

    db.session.delete(cat)
    db.session.commit()
    return jsonify({"ok": True})
