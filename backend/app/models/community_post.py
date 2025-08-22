    # 📂 /var/www/backend/app/models/community_post.py

from app.extensions import db  # SQLAlchemy 인스턴스를 가져옴
from datetime import datetime  # 작성일을 위한 모듈

class CommunityPost(db.Model):
    """
    커뮤니티 게시판의 게시글 데이터를 저장하는 테이블 모델입니다.
    """

    __tablename__ = 'community_posts'  # 실제 DB에 생성될 테이블 이름

    id = db.Column(db.Integer, primary_key=True)
    # 게시글 고유 ID (자동 증가, 기본 키)

    title = db.Column(db.String(100), nullable=False)
    # 게시글 제목. 최대 100자까지 저장 가능. 반드시 입력되어야 함.

    content = db.Column(db.Text, nullable=False)
    # 게시글 본문 내용. 길이 제한 없음. 반드시 입력되어야 함.

    category = db.Column(db.String(20), nullable=False)
    # 게시글 카테고리 (자유, 질문, 자랑 등). 반드시 선택되어야 함.

    author_email = db.Column(db.String(100), nullable=False)
    # 글쓴이 이메일. 로그인한 사용자의 이메일을 저장.

    author_nickname = db.Column(db.String(50), nullable=False)
    # 글쓴이 닉네임. 화면에 표시될 이름.

    image_path = db.Column(db.String(255))
    # 이미지 경로 저장 필드 추가
    
    created_at = db.Column(db.DateTime, default=datetime.utcnow)
    # 글 작성 시간. 기본값은 현재 UTC 시간.

    comments = db.relationship("Comment", back_populates="post", cascade="all, delete-orphan")
    # 댓글

    view_count = db.Column(db.Integer, default=0)
    # 조회수 카운트

    user_id = db.Column(db.Integer, db.ForeignKey("users.id", ondelete="CASCADE"), nullable=True)
    user = db.relationship("User", backref="community_posts", lazy=True)
    
    # 좋아요 관계
    likes = db.relationship("Like", backref="post", lazy="dynamic", cascade="all, delete-orphan")

    def __repr__(self):
        # 디버깅용 문자열 표현
        return f"<CommunityPost {self.title} by {self.author_nickname}>"
