"""
Vector store service for PGVector operations.
"""
import json
import uuid
from datetime import datetime
from typing import Optional
from sqlalchemy import text
from sqlalchemy.ext.asyncio import AsyncSession

from app.database import async_session
from app.config import get_settings

settings = get_settings()


class VectorStoreService:
    """Manage document chunks and vector search in PGVector."""

    async def store_chunks(
        self,
        document_id: str,
        chunks: list,
        embeddings: list[list[float]],
        metadata: Optional[dict] = None,
    ) -> int:
        """Store document chunks with their embeddings."""
        async with async_session() as session:
            for i, (chunk, embedding) in enumerate(zip(chunks, embeddings)):
                chunk_id = str(uuid.uuid4())
                embedding_str = "[" + ",".join(str(x) for x in embedding) + "]"
                content = chunk.content.replace("\x00", "")
                meta = json.dumps({
                    **(metadata or {}),
                    "token_count": chunk.token_count,
                })

                await session.execute(
                    text("""
                        INSERT INTO document_chunks
                            (id, document_id, chunk_index, content, page_number, embedding, metadata, created_at, updated_at)
                        VALUES
                            (:id, :document_id, :chunk_index, :content, :page_number, CAST(:embedding AS vector), CAST(:metadata AS jsonb), :now, :now)
                    """),
                    {
                        "id": chunk_id,
                        "document_id": document_id,
                        "chunk_index": chunk.chunk_index,
                        "content": content,
                        "page_number": chunk.page_number,
                        "embedding": embedding_str,
                        "metadata": meta,
                        "now": datetime.utcnow(),
                    }
                )

            await session.commit()
            return len(chunks)

    async def similarity_search(
        self,
        query_embedding: list[float],
        team_id: str,
        top_k: int = 10,
        filters: Optional[dict] = None,
    ) -> list[dict]:
        """Perform cosine similarity search with optional filters."""
        embedding_str = "[" + ",".join(str(x) for x in query_embedding) + "]"

        # Build filter conditions
        filter_conditions = ""
        params = {
            "embedding": embedding_str,
            "team_id": team_id,
            "top_k": top_k,
        }

        if filters:
            if "document_ids" in filters and filters["document_ids"]:
                filter_conditions += " AND d.id = ANY(:document_ids)"
                params["document_ids"] = filters["document_ids"]
            if "folder_ids" in filters and filters["folder_ids"]:
                filter_conditions += " AND d.folder_id = ANY(:folder_ids)"
                params["folder_ids"] = filters["folder_ids"]

        query = text(f"""
            SELECT
                dc.id,
                dc.document_id,
                dc.chunk_index,
                dc.content,
                dc.page_number,
                dc.metadata,
                d.original_name as document_name,
                d.uploaded_by,
                1 - (dc.embedding <=> CAST(:embedding AS vector)) as similarity_score
            FROM document_chunks dc
            JOIN documents d ON d.id = dc.document_id
            WHERE d.team_id = :team_id
              AND d.status = 'ready'
              {filter_conditions}
            ORDER BY dc.embedding <=> CAST(:embedding AS vector)
            LIMIT :top_k
        """)

        async with async_session() as session:
            result = await session.execute(query, params)
            rows = result.fetchall()

            return [
                {
                    "id": str(row.id),
                    "document_id": str(row.document_id),
                    "document_name": row.document_name,
                    "chunk_index": row.chunk_index,
                    "content": row.content,
                    "page_number": row.page_number,
                    "score": float(row.similarity_score),
                    "metadata": row.metadata,
                }
                for row in rows
            ]

    async def get_document_chunks(self, document_id: str) -> list[dict]:
        """Get all chunks for a document, ordered by chunk_index."""
        async with async_session() as session:
            result = await session.execute(
                text("""
                    SELECT id, chunk_index, content, page_number, metadata
                    FROM document_chunks
                    WHERE document_id = :document_id
                    ORDER BY chunk_index
                """),
                {"document_id": document_id}
            )
            rows = result.fetchall()
            return [
                {
                    "id": str(row.id),
                    "chunk_index": row.chunk_index,
                    "content": row.content,
                    "page_number": row.page_number,
                    "metadata": row.metadata,
                }
                for row in rows
            ]

    async def delete_document_chunks(self, document_id: str) -> int:
        """Delete all chunks for a document."""
        async with async_session() as session:
            result = await session.execute(
                text("DELETE FROM document_chunks WHERE document_id = :document_id"),
                {"document_id": document_id}
            )
            await session.commit()
            return result.rowcount

    async def update_document_status(
        self,
        document_id: str,
        status: str,
        chunk_count: int = 0,
        page_count: int = 0,
        error_message: Optional[str] = None,
    ):
        """Update document status in the documents table."""
        async with async_session() as session:
            await session.execute(
                text("""
                    UPDATE documents
                    SET status = :status,
                        chunk_count = :chunk_count,
                        page_count = :page_count,
                        error_message = :error_message,
                        updated_at = :now
                    WHERE id = :document_id
                """),
                {
                    "document_id": document_id,
                    "status": status,
                    "chunk_count": chunk_count,
                    "page_count": page_count,
                    "error_message": error_message,
                    "now": datetime.utcnow(),
                }
            )
            await session.commit()
