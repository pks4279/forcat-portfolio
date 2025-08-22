# 📁 /var/www/backend/app/models/users.py

from app.extensions import db
from datetime import datetime
from werkzeug.security import generate_password_hash, check_password_hash
from app.models.cats import Cat
from app.models.community_post import CommunityPost
from app.models.comment import Comment
from app.models.like import Like

class User(db.Model):
    __tablename__ = "users"
    __table_args__ = (db.UniqueConstraint('email', 'provider', name='unique_user_provider'),)

    id = db.Column(db.Integer, primary_key=True)
    email = db.Column(db.String(255), nullable=False, unique=True)
    password_hash = db.Column(db.String(255), nullable=True)  # 🔑 일반 로그인용 비밀번호 해시
    provider = db.Column(db.String(50), nullable=False)  # 🔑 'kakao', 'google' 등 또는 None
    nickname = db.Column(db.String(50), nullable=True)
    custom_nickname = db.Column(db.String(50), nullable=True)  # 🐱 사용자가 직접 설정한 닉네임
    created_at = db.Column(db.DateTime, default=datetime.utcnow, nullable=False)

    def set_password(self, password):
        self.password_hash = generate_password_hash(password)

    def check_password(self, password):
        return check_password_hash(self.password_hash, password)

    cats = db.relationship("Cat", backref="owner", lazy="dynamic")
    posts = db.relationship("CommunityPost", backref="author", lazy="dynamic", foreign_keys='CommunityPost.user_id')
    comments = db.relationship("Comment", back_populates="user", lazy="dynamic")
    likes = db.relationship("Like", backref="user", lazy="dynamic")