"""
Router for document ingestion pipeline.
"""
from fastapi import APIRouter, BackgroundTasks, UploadFile, File, Form, HTTPException
from typing import Optional
import json

from app.models.schemas import IngestResponse
from app.services.extractor import TextExtractor
from app.services.chunker import ChunkingService
from app.services.embedder import EmbeddingService
from app.services.vector_store import VectorStoreService

router = APIRouter()

extractor = TextExtractor()
chunker = ChunkingService()
embedder = EmbeddingService()
vector_store = VectorStoreService()


async def process_document_task(file_bytes: bytes, filename: str, document_id: str, uploader: str):
    """Background task to extract, chunk, embed, and store document."""
    try:
        # 1. Update status to processing
        await vector_store.update_document_status(document_id, 'processing')

        # 2. Extract Text
        pages = extractor.extract(file_bytes, filename)
        if not pages:
            await vector_store.update_document_status(
                document_id,
                'failed',
                page_count=0,
                error_message="No extractable text was found in the uploaded document.",
            )
            return

        # 3. Chunk Text
        chunks = chunker.chunk_pages(pages)
        if not chunks:
            await vector_store.update_document_status(
                document_id,
                'failed',
                page_count=len(pages),
                error_message="Document text was extracted, but no chunks could be generated.",
            )
            return

        # 4. Generate Embeddings (batch)
        texts = [chunk.content for chunk in chunks]
        embeddings = embedder.embed_batch(texts)

        # 5. Store in PGVector
        metadata = {
            "filename": filename,
            "uploader": uploader,
        }
        await vector_store.store_chunks(document_id, chunks, embeddings, metadata)

        # 6. Mark Ready
        await vector_store.update_document_status(
            document_id,
            'ready',
            chunk_count=len(chunks),
            page_count=len(pages)
        )

    except Exception as e:
        import traceback
        with open("error_log.txt", "a") as f:
            f.write(f"Error processing document {document_id}:\n{traceback.format_exc()}\n")
        print(f"Error processing document {document_id}: {e}")
        await vector_store.update_document_status(
            document_id,
            'failed',
            error_message=str(e),
        )


@router.post("", response_model=IngestResponse)
async def ingest_document(
    background_tasks: BackgroundTasks,
    file: UploadFile = File(...),
    document_id: str = Form(...),
    team_id: str = Form(...),
    filename: str = Form(...),
    uploaded_by: str = Form(...),
):
    """Receive a document from Laravel, process it in the background."""
    try:
        content = await file.read()

        background_tasks.add_task(
            process_document_task,
            content,
            filename,
            document_id,
            uploaded_by
        )

        return IngestResponse(
            document_id=document_id,
            status="processing",
            message="Document ingestion started in the background"
        )
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))
