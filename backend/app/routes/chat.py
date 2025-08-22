from flask import Blueprint, request, jsonify, current_app
from flask_jwt_extended import jwt_required, get_jwt_identity
from openai import OpenAI
from datetime import datetime
from sqlalchemy import func
import json
import os

from app.extensions import db
from app.models.users import User
from app.models.schedule import Schedule

try:
    from app.models.cat import Cat
except Exception:
    from app.models.cats import Cat

# ✅ 절대 경로로 고정: 최종 엔드포인트는 /api/chat
chat_bp = Blueprint("chat", __name__, url_prefix="/api/chat")

# OpenAI 키가 없더라도 import/기동은 되게 하고, 호출 시에만 체크
OPENAI_API_KEY = os.getenv("OPENAI_API_KEY")
client = OpenAI(api_key=OPENAI_API_KEY) if OPENAI_API_KEY else None

TYPE_MAP = {
    "vaccination": "vaccination", "예방접종": "vaccination", "접종": "vaccination", "백신": "vaccination",
    "deworming": "deworming", "구충제": "deworming", "구충": "deworming", "심장사상충": "deworming",
    "checkup": "checkup", "정기검진": "checkup", "검진": "checkup", "병원": "checkup", "내원": "checkup",
    "grooming": "grooming", "미용": "grooming", "그루밍": "grooming", "발톱": "grooming", "목욕": "grooming",
}
def normalize_type(t: str | None) -> str:
    if not t:
        return "checkup"
    k = t.strip().lower()
    if k in TYPE_MAP:
        return TYPE_MAP[k]
    contains = [
        ("vaccination", ["예방", "접종", "백신"]),
        ("deworming", ["구충", "사상충", "벌레"]),
        ("checkup", ["검진", "병원", "내원", "진료"]),
        ("grooming", ["미용", "그루밍", "목욕", "발톱"]),
    ]
    for canon, keys in contains:
        if any(s in k for s in keys):
            return canon
    return "checkup"

SYSTEM_RULES = (
    "너는 ForCat 웹사이트의 고양이 전문 상담사야. "
    "고양이 건강, 사료, 일정, 고양이 등록, 프로필, 커뮤니티 등 ForCat 관련 질문만 답해. "
    "기타 주제는 '고양이나 ForCat 관련 질문만 도와드릴 수 있어요 🐾'라고 답해. "
    "일정 등록 요청이 오면 create_schedule 툴을 반드시 호출하고, "
    "cat_name, type(vaccination|deworming|checkup|grooming), date(YYYY-MM-DD), title을 정확히 넣어."
)

CREATE_SCHEDULE_TOOL = {
    "type": "function",
    "function": {
        "name": "create_schedule",
        "description": "사용자의 요청대로 일정을 생성한다. (Schedule: user_id, cat_id, title, type, date)",
        "parameters": {
            "type": "object",
            "properties": {
                "cat_id":   {"type": "integer", "description": "고양이 ID (cat_name이 있으면 생략 가능)"},
                "cat_name": {"type": "string",  "description": "고양이 이름 (필수 또는 cat_id 대체)"},
                "title":    {"type": "string",  "description": "일정 제목 (필수)"},
                "type":     {"type": "string",  "enum": ["vaccination", "deworming", "checkup", "grooming"]},
                "date":     {"type": "string",  "description": "YYYY-MM-DD 형식 (필수)"}
            },
            "required": ["title", "type", "date", "cat_name"]
        }
    }
}

def _resolve_cat_id_for_user(user_id: int, cat_id: int | None, cat_name: str | None) -> int:
    if cat_id:
        cat = Cat.query.filter_by(id=cat_id, user_id=user_id).first()
        if not cat:
            raise ValueError("해당 고양이(ID)가 사용자에게 없어요.")
        return cat.id

    if not cat_name or not cat_name.strip():
        raise ValueError("고양이 이름 또는 ID를 알려주세요.")

    name_norm = cat_name.strip()

    exact = (
        Cat.query
        .filter(Cat.user_id == user_id, func.lower(Cat.name) == func.lower(name_norm))
        .all()
    )
    if len(exact) == 1:
        return exact[0].id
    if len(exact) > 1:
        raise ValueError("같은 이름의 고양이가 여러 마리예요. ID로 지정해 주세요.")

    partial = (
        Cat.query
        .filter(Cat.user_id == user_id, Cat.name.ilike(f"%{name_norm}%"))
        .all()
    )
    if len(partial) == 1:
        return partial[0].id
    if len(partial) == 0:
        raise ValueError("해당 이름의 고양이를 찾을 수 없어요.")
    raise ValueError("비슷한 이름의 고양이가 여러 마리예요. ID로 지정해 주세요.")

def guess_cat_name_from_message(user_id: int, message: str) -> str | None:
    if not message:
        return None
    cats_for_user = Cat.query.filter_by(user_id=user_id).all()
    for cat in cats_for_user:
        if cat.name and cat.name in message:
            return cat.name
    return None

def _insert_schedule(user_id: int, payload: dict) -> tuple[int, str]:
    try:
        cat_id        = payload.get("cat_id")
        cat_name      = payload.get("cat_name")
        title         = (payload.get("title") or "").strip()
        schedule_type = payload.get("type")
        date_str      = payload.get("date")

        if not schedule_type:
            raise ValueError("일정 종류(type)를 알려주세요.")
        if not date_str:
            raise ValueError("날짜(date)를 알려주세요.")
        if not title:
            title = schedule_type

        schedule_type = normalize_type(schedule_type)
        resolved_cat_id = _resolve_cat_id_for_user(user_id, cat_id, cat_name)
        cat = Cat.query.filter_by(id=resolved_cat_id, user_id=user_id).first()
        if not cat:
            raise ValueError("고양이를 찾는 데 실패했어요.")
        confirmed_cat_name = cat.name

        schedule_date = datetime.strptime(date_str, "%Y-%m-%d").date()

        new_schedule = Schedule(
            user_id=user_id,
            cat_id=resolved_cat_id,
            title=title,
            type=schedule_type,
            date=schedule_date
        )
        db.session.add(new_schedule)
        db.session.commit()
        return new_schedule.id, confirmed_cat_name

    except Exception:
        db.session.rollback()
        raise

# 헬스체크용 (옵션)
@chat_bp.get("/ping")
def ping():
    return jsonify({"ok": True, "where": "/api/chat/ping"}), 200

@chat_bp.post("")
@jwt_required()
def chat_with_bot():
    email = get_jwt_identity()
    user = User.query.filter_by(email=email).first()
    if not user:
        return jsonify({"reply": "인증된 사용자를 찾을 수 없습니다."}), 401

    data = request.get_json(silent=True) or {}
    user_message = data.get("message", "").strip()
    if not user_message:
        return jsonify({"reply": "메시지를 입력해주세요."}), 200

    # OpenAI 키 없으면 친절 에러
    if client is None:
        current_app.logger.warning("OPENAI_API_KEY not set")
        return jsonify({"reply": "챗봇 설정이 준비되지 않았어요. 잠시 후 다시 시도해 주세요 😿"}), 200

    try:
        # 사용자 고양이 이름들을 모델 힌트로 제공
        user_cats = Cat.query.with_entities(Cat.name).filter_by(user_id=user.id).all()
        cat_names_hint = ", ".join([c.name for c in user_cats if c.name])

        resp = client.chat.completions.create(
            model="gpt-4o-mini",
            tools=[CREATE_SCHEDULE_TOOL],
            tool_choice="auto",
            messages=[
                {"role": "system", "content": "너는 고양이 상담사야. 집사에게 친절하게 반응해."},
                {"role": "system", "content": SYSTEM_RULES},
                {"role": "system", "content": f"사용자의 고양이 이름 후보: {cat_names_hint or '없음'}"},
                {"role": "user", "content": user_message},
            ],
        )

        msg = resp.choices[0].message
        tool_calls = getattr(msg, "tool_calls", None)

        if tool_calls:
            created_ids, replies = [], []
            for tc in tool_calls:
                if tc.type == "function" and tc.function.name == "create_schedule":
                    try:
                        args = json.loads(tc.function.arguments or "{}")
                    except Exception:
                        args = {}
                    if not args.get("cat_name") and not args.get("cat_id"):
                        guessed = guess_cat_name_from_message(user.id, user_message)
                        if guessed:
                            args["cat_name"] = guessed
                    if not args.get("title") and args.get("type"):
                        args["title"] = args["type"]

                    try:
                        new_id, cat_name_final = _insert_schedule(user_id=user.id, payload=args)
                        created_ids.append(new_id)
                        replies.append(
                            f"📅 [{cat_name_final}] '{args.get('title')}' 일정을 {args.get('date')}에 등록했어요"
                        )
                    except ValueError as ve:
                        replies.append(f"⚠️ {ve}")
                    except Exception:
                        current_app.logger.exception("chat schedule error")
                        replies.append("서버 처리 중 오류가 났어요. 잠시 후 다시 시도해 주세요 😿")

            return jsonify({
                "reply": " ".join(replies) if replies else "일정을 등록했어요.",
                "created_schedule_ids": created_ids
            }), 200

        reply_text = msg.content or "도와드릴 내용을 이해하지 못했어요. 다시 말씀해 주세요 🐾"
        return jsonify({"reply": reply_text}), 200

    except Exception:
        try:
            db.session.rollback()
        except Exception:
            pass
        current_app.logger.exception("chat general error")
        return jsonify({"reply": "서버 오류가 발생했어요 😿"}), 200
