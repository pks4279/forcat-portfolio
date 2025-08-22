# backend/app/models/cats.py
from app.extensions import db
from datetime import datetime

class Cat(db.Model):
    __tablename__ = "cats"

    id = db.Column(db.Integer, primary_key=True)
    user_id = db.Column(db.Integer, db.ForeignKey("users.id", ondelete="CASCADE"), nullable=False)
    name = db.Column(db.String(50), nullable=False)
    birth_date = db.Column(db.Date)
    breed = db.Column(db.String(100))
    gender = db.Column(
        db.String(50),
        db.CheckConstraint(
            "gender IN ('암컷', '수컷', '암컷 (중성화)', '수컷 (중성화)')",
            name="check_gender"
        )
    )
    weight = db.Column(db.Numeric(5, 2))
    profile_image = db.Column(db.Text)
    created_at = db.Column(db.DateTime, default=datetime.utcnow)
