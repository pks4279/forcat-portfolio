# backend/app/models/comment.py
from app.models.community_post import CommunityPost
from app.extensions import db
from datetime import datetime

class Comment(db.Model):
    __tablename__ = 'comment'

    id = db.Column(db.Integer, primary_key=True)
    content = db.Column(db.Text, nullable=False)
    created_at = db.Column(db.DateTime, default=datetime.utcnow)

    # 🔽 Foreign Keys
    post_id = db.Column(db.Integer, db.ForeignKey('community_posts.id'), nullable=False)
    user_id = db.Column(db.Integer, db.ForeignKey('users.id'), nullable=False)

    # 🔽 ✅ 대댓글용 parent_id 필드
    parent_id = db.Column(db.Integer, db.ForeignKey('comment.id'), nullable=True)

    # 관계 설정
    post = db.relationship("CommunityPost", back_populates="comments")
    user = db.relationship("User", back_populates="comments")

    # 🔁 자기 자신과 관계 설정 (부모 댓글과 답글)
    replies = db.relationship("Comment", backref=db.backref("parent", remote_side=[id]), lazy='dynamic')
