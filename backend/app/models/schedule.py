# 📁 /var/www/backend/app/models/schedule.py

from app.extensions import db
from datetime import date, datetime

class Schedule(db.Model):
    __tablename__ = "cat_schedule"

    id = db.Column(db.Integer, primary_key=True)
    
    user_id = db.Column(db.Integer, db.ForeignKey("users.id", ondelete="CASCADE"), nullable=False)
    cat_id = db.Column(db.Integer, db.ForeignKey("cats.id", ondelete="CASCADE"), nullable=False)

    title = db.Column(db.String(255), nullable=False)
    type = db.Column(db.String(20), nullable=False)  # e.g. 'vaccination', 'checkup', ...
    date = db.Column(db.Date, nullable=False)

    created_at = db.Column(db.DateTime, default=datetime.utcnow, nullable=False)

    # 🔁 관계 설정 (선택사항)
    user = db.relationship("User", backref=db.backref("schedules", lazy=True, cascade="all, delete"))
    cat = db.relationship("Cat", backref=db.backref("schedules", lazy=True, cascade="all, delete"))
