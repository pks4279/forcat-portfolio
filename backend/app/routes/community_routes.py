# backend/app/routes/community_routes.py
from flask import Blueprint, request, jsonify, current_app, abort
from flask_jwt_extended import jwt_required, get_jwt_identity, verify_jwt_in_request
from app.models.community_post import CommunityPost
from app.models.users import User
from app.models.comment import Comment
from app.models.like import Like
from app.extensions import db
from werkzeug.utils import secure_filename
import os, uuid

community_bp = Blueprint('community', __name__)

ALLOWED_EXTENSIONS = {'png', 'jpg', 'jpeg', 'gif'}

def allowed_file(filename):
    return '.' in filename and filename.rsplit('.', 1)[1].lower() in ALLOWED_EXTENSIONS

def get_current_user():
    email = get_jwt_identity()
    return User.query.filter_by(email=email).first()

def save_uploaded_image(image):
    if image and allowed_file(image.filename):
        ext = image.filename.rsplit('.', 1)[1].lower()
        unique_filename = f"{uuid.uuid4().hex}.{ext}"
        upload_folder = current_app.config.get("UPLOAD_FOLDER")
        os.makedirs(upload_folder, exist_ok=True)
        save_path = os.path.join(upload_folder, unique_filename)
        image.save(save_path)
        return f"/static/uploads/{unique_filename}"
    return None

def is_author(obj, email):
    return getattr(obj, 'author_email', None) == email or getattr(getattr(obj, 'user', None), 'email', None) == email

@community_bp.route("/", methods=["GET"])
def community():
    logged_in, nickname = False, None
    try:
        verify_jwt_in_request(optional=True)
        user = get_current_user()
        if user:
            logged_in = True
            nickname = user.custom_nickname or user.nickname
    except:
        pass

    page = int(request.args.get("page", 1))
    limit = int(request.args.get("limit", 20))
    offset = (page - 1) * limit

    posts_query = CommunityPost.query.order_by(CommunityPost.id.desc())
    total = posts_query.count()
    posts = posts_query.offset(offset).limit(limit).all()

    post_list = [
        {
            "id": p.id,
            "title": p.title,
            "author": p.author_nickname,
            "category": p.category,
            "created_at": p.created_at.isoformat(),
            "image_path": p.image_path,
            "comment_count": Comment.query.filter_by(post_id=p.id).count(),
            "like_count": Like.query.filter_by(post_id=p.id).count(),  # ❤️ 좋아요 수 추가
            "view_count": p.view_count
        } for p in posts
    ]

    return jsonify({
        "logged_in": logged_in,
        "nickname": nickname,
        "posts": post_list,
        "total": total,
        "page": page,
        "limit": limit,
        "total_pages": (total + limit - 1) // limit  # 올림 처리
    })

@community_bp.route("/create", methods=["POST"])
@jwt_required()
def create_post():
    try:
        user = get_current_user()
        if not user:
            return jsonify({"error": "인증 실패"}), 401

        title = request.form.get("title", "").strip()
        content = request.form.get("content", "").strip()
        category = request.form.get("category", "").strip()
        image = request.files.get("image")
        image_path = save_uploaded_image(image)

        post = CommunityPost(
            title=title,
            content=content,
            category=category,
            author_email=user.email,
            author_nickname=user.custom_nickname or user.nickname,
            image_path=image_path,
            user_id = user.id
        )
        db.session.add(post)
        db.session.commit()
        return jsonify({"message": "게시글 작성 완료"}), 201
    except Exception as e:
        import traceback
        traceback.print_exc()
        return jsonify({"error": "서버 내부 오류", "detail": str(e)}), 500

@community_bp.route("/post/<int:post_id>", methods=["GET"])
def view_post(post_id):
    post = CommunityPost.query.get_or_404(post_id)
    logged_in, nickname = False, None
    try:
        verify_jwt_in_request(optional=True)
        user = get_current_user()
        if user:
            logged_in = True
            nickname = user.custom_nickname or user.nickname
    except:
        pass

    comments = Comment.query.filter_by(post_id=post_id).order_by(Comment.created_at.asc()).all()
    comment_list = [
        {
            "id": c.id,
            "content": c.content,
            "users_id": c.user_id,
            "nickname": c.user.custom_nickname or c.user.nickname,
            "parent_id": c.parent_id,
            "created_at": c.created_at.isoformat()
        } for c in comments
    ]

    return jsonify({
        "logged_in": logged_in,
        "nickname": nickname,
        "post": {
            "id": post.id,
            "title": post.title,
            "content": post.content,
            "author": post.author_nickname,
            "created_at": post.created_at.isoformat(),
            "image_path": post.image_path
        },
        "comments": comment_list
    })

@community_bp.route("/post/<int:post_id>/edit", methods=["POST"])
@jwt_required()
def edit_post(post_id):
    post = CommunityPost.query.get_or_404(post_id)
    user = get_current_user()
    if not user or not is_author(post, user.email):
        return jsonify({"error": "수정 권한 없음"}), 403

    post.title = request.form.get("title", post.title)
    post.content = request.form.get("content", post.content)
    image = request.files.get("image")

    if image:
        new_path = save_uploaded_image(image)
        if post.image_path:
            try:
                old_path = os.path.join(current_app.root_path, post.image_path.lstrip("/"))
                if os.path.exists(old_path):
                    os.remove(old_path)
            except:
                pass
        post.image_path = new_path

    db.session.commit()
    return jsonify({"message": "수정 되었습니다!"})

@community_bp.route("/post/<int:post_id>/delete", methods=["POST"])
@jwt_required()
def delete_post(post_id):
    post = CommunityPost.query.get_or_404(post_id)
    user = get_current_user()
    if not user or not is_author(post, user.email):
        return jsonify({"error": "삭제 권한 없음"}), 403

    db.session.delete(post)
    db.session.commit()
    return jsonify({"message": "삭제 되었습니다!"})

# ✅ 댓글 등록
@community_bp.route("/post/<int:post_id>/comment", methods=["POST"])
@jwt_required()
def add_comment(post_id):
    data = request.get_json()
    content = data.get("content", "").strip()

    if not content:
        return jsonify({"error": "내용이 비어있습니다."}), 400

    user = get_current_user()
    if not user:
        return jsonify({"error": "인증 실패"}), 401

    comment = Comment(
        post_id=post_id,
        content=content,
        user_id=user.id,
        parent_id=None  # ✅ 일반 댓글
    )
    db.session.add(comment)
    db.session.commit()

    return jsonify({"message": "댓글 등록 완료"}), 201

# ✅ 댓글 수정
@community_bp.route("/comment/<int:comment_id>", methods=["PATCH"])
@jwt_required()
def edit_comment(comment_id):
    data = request.get_json()
    new_content = data.get("content", "").strip()

    if not new_content:
        return jsonify({"error": "댓글 내용이 비어있습니다."}), 400

    comment = Comment.query.get_or_404(comment_id)
    user = get_current_user()

    if not user or not is_author(comment, user.email):
        return jsonify({"error": "수정 권한이 없습니다."}), 403

    comment.content = new_content
    db.session.commit()
    return jsonify({"message": "댓글 수정 완료"}), 200


# ✅ 댓글 삭제
@community_bp.route("/comment/<int:comment_id>", methods=["DELETE"])
@jwt_required()
def delete_comment(comment_id):
    comment = Comment.query.get_or_404(comment_id)
    user = get_current_user()

    if not user or not is_author(comment, user.email):
        return jsonify({"error": "삭제 권한이 없습니다."}), 403

    db.session.delete(comment)
    db.session.commit()
    return jsonify({"message": "댓글 삭제 완료"}), 200


# ✅ 대댓글 작성 (parent_id 포함)
@community_bp.route("/post/<int:post_id>/comment/<int:parent_id>", methods=["POST"])
@jwt_required()
def add_reply(post_id, parent_id):
    data = request.get_json()
    content = data.get("content", "").strip()

    if not content:
        return jsonify({"error": "내용이 비어있습니다."}), 400

    user = get_current_user()
    if not user:
        return jsonify({"error": "인증 실패"}), 401

    # 부모 댓글 유효성 확인
    parent_comment = Comment.query.get(parent_id)
    if not parent_comment or parent_comment.post_id != post_id:
        return jsonify({"error": "잘못된 부모 댓글"}), 400

    reply = Comment(
        post_id=post_id,
        content=content,
        user_id=user.id,
        parent_id=parent_id
    )
    db.session.add(reply)
    db.session.commit()

    return jsonify({"message": "대댓글 등록 완료"}), 201


# ❤️ 좋아요 토글
@community_bp.route("/post/<int:post_id>/like", methods=["POST"])
@jwt_required()
def toggle_like(post_id):
    user_email = get_jwt_identity()
    print("✅ user_email:", user_email)
    user = User.query.filter_by(email=user_email).first()
    if not user:
        print("❌ 사용자 없음")
        return jsonify({"error": "사용자 없음"}), 404
    
    print("✅ user.id:", user.id)

    existing = Like.query.filter_by(post_id=post_id, user_id=user.id).first()
    print("✅ 기존 좋아요 있음?", existing is not None)

    if existing:
        db.session.delete(existing)
        db.session.commit()
        return jsonify({"liked": False})
    else:
        new_like = Like(post_id=post_id, user_id=user.id)
        db.session.add(new_like)
        db.session.commit()
        return jsonify({"liked": True})

# 👍 좋아요 수 조회
@community_bp.route("/post/<int:post_id>/likes", methods=["GET"])
def get_like_count(post_id):
    count = Like.query.filter_by(post_id=post_id).count()
    return jsonify({"count": count})