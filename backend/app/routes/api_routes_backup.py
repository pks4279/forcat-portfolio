# 📂 /var/www/backend/app/routes/api_routes.py

from flask import Blueprint, request, jsonify
from flask_jwt_extended import (
    create_access_token, jwt_required, unset_jwt_cookies,
    get_jwt_identity, set_access_cookies, verify_jwt_in_request
)
from datetime import timedelta
from app.models.users import User
from app.models.community_post import CommunityPost
from app.extensions import db

api_bp = Blueprint('api', __name__, url_prefix="/api")


# ✅ 로그인 여부 판단 함수
def get_user_info():
    try:
        verify_jwt_in_request()
        email = get_jwt_identity()
        if email:
            user = User.query.filter_by(email=email).first()
            if user:
                return True, user.custom_nickname or user.nickname
    except Exception:
        pass
    return False, None


# ✅ 회원가입
@api_bp.route("/signup", methods=["POST"])
def api_signup():
    data = request.get_json()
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
    response = jsonify({"msg": "회원가입 성공", "nickname": nickname})
    set_access_cookies(response, token)
    return response, 201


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
    response = jsonify({"msg": "로그아웃 완료"})
    unset_jwt_cookies(response)
    return response


# ✅ JWT 인증 확인
@api_bp.route("/me", methods=["GET"])
@jwt_required()
from flask import current_app
from flask_jwt_extended import verify_jwt_in_request, get_jwt_identity, get_jwt

@api_bp.route("/me")
def me():
    try:
        verify_jwt_in_request(optional=False)
        return jsonify({"logged_in": True, "email": get_jwt_identity(), "claims": get_jwt()}), 200
    except Exception as e:
        current_app.logger.exception("[/api/me] verify failed")
        return jsonify({"logged_in": False, "error": str(e)}), 401

@jwt.invalid_token_loader
def _invalid(reason):
    current_app.logger.error("[JWT] invalid: %s", reason); return jsonify(msg="invalid"), 401

@jwt.expired_token_loader
def _expired(h,p):
    current_app.logger.error("[JWT] expired: %s", p); return jsonify(msg="expired"), 401

@jwt.unauthorized_loader
def _unauth(reason):
    current_app.logger.error("[JWT] unauthorized: %s", reason); return jsonify(msg="unauthorized"), 401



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
    })


# ✅ 닉네임 수정
@api_bp.route("/update_nickname", methods=["POST"])
@jwt_required()
def update_nickname():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()
    new_nick = request.json.get("custom_nickname")

    if new_nick:
        user.custom_nickname = new_nick
        db.session.commit()
        return jsonify({"message": "닉네임이 변경되었습니다."})

    return jsonify({"error": "닉네임이 비어 있습니다."}), 400


# ✅ 게시글 목록 조회
@api_bp.route("/posts", methods=["GET"])
def get_all_posts():
    posts = CommunityPost.query.order_by(CommunityPost.created_at.desc()).all()
    result = [
        {
            "id": post.id,
            "title": post.title,
            "author": post.author_nickname,
            "created_at": post.created_at.isoformat(),
            "category": post.category,
            "image": post.image_path or ""
        } for post in posts
    ]
    return jsonify(result), 200


# ✅ 내 주변 냥 스팟 (로그인 여부 포함)
@api_bp.route("/nearby", methods=["GET"])
def nearby_facilities():
    logged_in, nickname = get_user_info()
    return jsonify({"logged_in": logged_in, "nickname": nickname})

# My ForCat
@api_bp.route("/statistics", methods=["GET"])
@jwt_required()
def get_user_statistics():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()

    if not user:
        return jsonify({"error": "유저를 찾을 수 없습니다."}), 404

    try:
        # 🔄 email 기준으로 게시글 검색
        posts = CommunityPost.query.filter_by(author_email=email).all()
        total_likes = sum(post.likes.count() for post in posts)

        stats = {
            "cats": user.cats.count(),
            "posts": len(posts),
            "comments": user.comments.count(),
            "likes": total_likes
        }

        print("[DEBUG] 통계 데이터 계산 성공:", stats)
        return jsonify(stats), 200

    except Exception as e:
        import traceback
        print("[ERROR] 통계 계산 중 예외 발생:")
        traceback.print_exc()
        return jsonify({"error": "통계 계산 중 에러 발생"}), 500

