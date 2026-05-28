import asyncio
from sqlalchemy import text
from app.database import async_session

async def check():
    async with async_session() as session:
        # Check column dimension
        result = await session.execute(text("SELECT atttypmod FROM pg_attribute WHERE attrelid = 'document_chunks'::regclass AND attname = 'embedding'"))
        dim = result.scalar()
        print(f"Dimension in DB (via AI Service session): {dim}")
        
        # Check if we can search with 384
        try:
            fake_vec = "[" + ",".join(["0.1"] * 384) + "]"
            await session.execute(text("SELECT id FROM document_chunks ORDER BY embedding <=> CAST(:vec AS vector) LIMIT 1"), {"vec": fake_vec})
            print("Successfully performed a 384-dim search.")
        except Exception as e:
            print(f"Failed 384-dim search: {e}")

asyncio.run(check())
