"""fix likes table name

Revision ID: fec39b84e67b
Revises: 
Create Date: 2025-07-24 06:30:52.090131
"""

from alembic import op
import sqlalchemy as sa
from sqlalchemy.dialects import postgresql
from sqlalchemy import Integer, column, table

# revision identifiers, used by Alembic.
revision = 'fec39b84e67b'
down_revision = None
branch_labels = None
depends_on = None


def upgrade():
    # 📌 cat_schedule.created_at nullable=False
    with op.batch_alter_table('cat_schedule', schema=None) as batch_op:
        batch_op.alter_column('created_at',
            existing_type=postgresql.TIMESTAMP(),
            nullable=False,
            existing_server_default=sa.text('CURRENT_TIMESTAMP')
        )

    # 📌 chats.users_id 외래키 재설정
    with op.batch_alter_table('chats', schema=None) as batch_op:
        batch_op.drop_constraint(batch_op.f('chats_user_id_fkey'), type_='foreignkey')
        batch_op.create_foreign_key('fk_chats_users', 'users', ['users_id'], ['id'], ondelete='CASCADE')

    # 📌 community_posts.users_id 추가 및 FK
    with op.batch_alter_table('community_posts', schema=None) as batch_op:
        batch_op.add_column(sa.Column('users_id', sa.Integer(), nullable=True))
        batch_op.create_foreign_key('fk_community_posts_users', 'users', ['users_id'], ['id'], ondelete='CASCADE')

    # ✅ 기존 게시글 users_id = 1로 채워넣기 (주의: ID 1 유저가 있어야 함)
    community_posts = table('community_posts', column('users_id', Integer))
    op.execute(community_posts.update().values(users_id=1))

    # 📌 users_id를 이제 NOT NULL로 설정
    with op.batch_alter_table('community_posts', schema=None) as batch_op:
        batch_op.alter_column('users_id', nullable=False)

    # 📌 likes 테이블 외래키 재정의
    with op.batch_alter_table('likes', schema=None) as batch_op:
        batch_op.drop_constraint(batch_op.f('likes_post_id_user_id_key'), type_='unique')
        batch_op.create_foreign_key('fk_likes_users', 'users', ['users_id'], ['id'], ondelete='CASCADE')
        batch_op.create_foreign_key('fk_likes_posts', 'community_posts', ['post_id'], ['id'], ondelete='CASCADE')


def downgrade():
    # ⬅️ likes FK 제거 및 유니크 제약 복원
    with op.batch_alter_table('likes', schema=None) as batch_op:
        batch_op.drop_constraint('fk_likes_posts', type_='foreignkey')
        batch_op.drop_constraint('fk_likes_users', type_='foreignkey')
        batch_op.create_unique_constraint(batch_op.f('likes_post_id_user_id_key'), ['post_id', 'users_id'], postgresql_nulls_not_distinct=False)

    # ⬅️ community_posts.users_id 제거
    with op.batch_alter_table('community_posts', schema=None) as batch_op:
        batch_op.drop_constraint('fk_community_posts_users', type_='foreignkey')
        batch_op.drop_column('users_id')

    # ⬅️ chats 외래키 원상복구
    with op.batch_alter_table('chats', schema=None) as batch_op:
        batch_op.drop_constraint('fk_chats_users', type_='foreignkey')
        batch_op.create_foreign_key(batch_op.f('chats_user_id_fkey'), 'users', ['users_id'], ['id'], ondelete='CASCADE')

    # ⬅️ cat_schedule.created_at nullable 원래대로
    with op.batch_alter_table('cat_schedule', schema=None) as batch_op:
        batch_op.alter_column('created_at',
            existing_type=postgresql.TIMESTAMP(),
            nullable=True,
            existing_server_default=sa.text('CURRENT_TIMESTAMP')
        )
