# 📂 /var/www/backend/app/routes/api_routes.py

import logging
from datetime import timedelta
from flask import Blueprint, request, jsonify, current_app
from flask_jwt_extended import (
    create_access_token, jwt_required, unset_jwt_cookies,
    get_jwt_identity, set_access_cookies, verify_jwt_in_request, get_jwt
)
from app.models.users import User
from app.models.community_post import CommunityPost
from app.extensions import db

api_bp = Blueprint('api', __name__, url_prefix="/api")
log = logging.getLogger(__name__)

# ✅ 로그인 여부 판단 함수
def get_user_info():
    try:
        verify_jwt_in_request()
        email = get_jwt_identity()
        if email:
            user = User.query.filter_by(email=email).first()
            if user:
                return True, (user.custom_nickname or user.nickname)
    except Exception:
        pass
    return False, None

# ✅ 회원가입
@api_bp.route("/signup", methods=["POST"])
def api_signup():
    data = request.get_json(silent=True) or {}
    email = data.get("email")
    password = data.get("password")
    nickname = data.get("nickname", "냥집사")

    if not email or not password:
        return jsonify({"error": "값을 입력해주세요."}), 400

    if User.query.filter_by(email=email).first():
        return jsonify({"error": "이미 존재하는 이메일입니다."}), 409

    new_user = User(email=email, nickname=nickname, provider="local")
    new_user.set_password(password)
    db.session.add(new_user)
    db.session.commit()

    token = create_access_token(identity=new_user.email)
    resp = jsonify({"msg": "회원가입 성공", "nickname": nickname})
    set_access_cookies(resp, token)
    return resp, 201

# ✅ 로그인
@api_bp.route("/login", methods=["POST"])
def api_login():
    data = request.get_json(silent=True) or {}
    email = data.get("email")
    password = data.get("password")
    remember = data.get("remember", False)

    user = User.query.filter_by(email=email, provider="local").first()
    if user and user.check_password(password):
        expires = timedelta(days=7) if remember else timedelta(hours=1)
        token = create_access_token(identity=user.email, expires_delta=expires)
        nickname = user.custom_nickname or user.nickname

        resp = jsonify({"msg": "로그인 성공", "nickname": nickname})
        set_access_cookies(resp, token)
        try:
            current_app.logger.info("Login Set-Cookie: %s", resp.headers.getlist("Set-Cookie"))
        except Exception:
            pass
        return resp, 200

    return jsonify({"msg": "로그인 실패"}), 401

# ✅ 로그아웃
@api_bp.route("/logout", methods=["POST"])
def api_logout():
    resp = jsonify({"msg": "로그아웃 완료"})
    unset_jwt_cookies(resp)
    return resp, 200

# ✅ JWT 인증 확인 (단일 라우트)
@api_bp.route("/me", methods=["GET"])
def me():
    try:
        verify_jwt_in_request(optional=False)
        return jsonify({
            "logged_in": True,
            "email": get_jwt_identity(),
            "claims": get_jwt()
        }), 200
    except Exception as e:
        current_app.logger.exception("[/api/me] verify failed")
        return jsonify({"logged_in": False, "error": str(e)}), 401

# ✅ 유저 정보 조회
@api_bp.route("/userinfo", methods=["GET"])
@jwt_required()
def get_userinfo():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()
    if not user:
        return jsonify({"error": "유저 없음"}), 404
    return jsonify({
        "email": user.email,
        "nickname": user.custom_nickname or user.nickname,
        "provider": user.provider
    }), 200

# ✅ 닉네임 수정
@api_bp.route("/update_nickname", methods=["POST"])
@jwt_required()
def update_nickname():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()
    new_nick = (request.get_json(silent=True) or {}).get("custom_nickname")

    if not user:
        return jsonify({"error": "유저 없음"}), 404
    if not new_nick:
        return jsonify({"error": "닉네임이 비어 있습니다."}), 400

    user.custom_nickname = new_nick
    db.session.commit()
    return jsonify({"message": "닉네임이 변경되었습니다."}), 200

# ✅ 게시글 목록 조회
@api_bp.route("/posts", methods=["GET"])
def get_all_posts():
    posts = CommunityPost.query.order_by(CommunityPost.created_at.desc()).all()
    result = [{
        "id": p.id,
        "title": p.title,
        "author": p.author_nickname,
        "created_at": p.created_at.isoformat(),
        "category": p.category,
        "image": p.image_path or ""
    } for p in posts]
    return jsonify(result), 200

# ✅ 내 주변 냥 스팟 (로그인 여부 포함)
@api_bp.route("/nearby", methods=["GET"])
def nearby_facilities():
    logged_in, nickname = get_user_info()
    return jsonify({"logged_in": logged_in, "nickname": nickname}), 200

# ✅ My ForCat 통계
@api_bp.route("/statistics", methods=["GET"])
@jwt_required()
def get_user_statistics():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()
    if not user:
        return jsonify({"error": "유저를 찾을 수 없습니다."}), 404

    try:
        posts = CommunityPost.query.filter_by(author_email=email).all()
        total_likes = sum(post.likes.count() for post in posts)

        stats = {
            "cats": user.cats.count(),
            "posts": len(posts),
            "comments": user.comments.count(),
            "likes": total_likes
        }
        current_app.logger.info("[DEBUG] 통계 데이터 계산 성공: %s", stats)
        return jsonify(stats), 200

    except Exception as e:
        current_app.logger.exception("[ERROR] 통계 계산 중 예외 발생")
        return jsonify({"error": "통계 계산 중 에러 발생"}), 500
