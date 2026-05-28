"""
Celery worker tasks for background processing.
"""
import asyncio
from celery import Celery
from app.config import get_settings

settings = get_settings()

celery_app = Celery(
    "docksy_worker",
    broker=settings.redis_url,
    backend=settings.redis_url,
)

celery_app.conf.update(
    task_serializer='json',
    accept_content=['json'],
    result_serializer='json',
    timezone='UTC',
    enable_utc=True,
    worker_concurrency=2,  # Keep low for heavy embedding tasks
)

# Initialize services inside worker
from app.services.extractor import TextExtractor
from app.services.chunker import ChunkingService
from app.services.embedder import EmbeddingService
from app.services.vector_store import VectorStoreService

extractor_service = None
chunker_service = None
embedder_service = None
vector_store_service = None


@celery_app.on_after_configure.connect
def setup_services(sender, **kwargs):
    """Setup services when Celery starts."""
    global extractor_service, chunker_service, embedder_service, vector_store_service
    extractor_service = TextExtractor()
    chunker_service = ChunkingService()
    embedder_service = EmbeddingService()
    vector_store_service = VectorStoreService()

    # We must load the model synchronously or via an event loop wrapper
    # For a real Celery setup, doing this via asyncio.run is necessary
    import asyncio
    asyncio.run(embedder_service.load_model())


@celery_app.task(bind=True, max_retries=3)
def process_document(self, file_path: str, filename: str, document_id: str, uploader: str):
    """
    Background job to process a document.
    Reads file, extracts text, chunks, embeds, and stores in PGVector.
    """
    import os
    
    # Needs a new event loop for async vector store operations within sync Celery task
    loop = asyncio.get_event_loop()
    
    if not os.path.exists(file_path):
        loop.run_until_complete(
            vector_store_service.update_document_status(
                document_id,
                'failed',
                error_message="File not found on disk",
            )
        )
        return False

    try:
        loop.run_until_complete(
            vector_store_service.update_document_status(document_id, 'processing')
        )

        with open(file_path, 'rb') as f:
            file_bytes = f.read()

        # Extract
        pages = extractor_service.extract(file_bytes, filename)
        if not pages:
            loop.run_until_complete(
                vector_store_service.update_document_status(
                    document_id,
                    'failed',
                    page_count=0,
                    error_message="No extractable text was found in the uploaded document.",
                )
            )
            return False

        # Chunk
        chunks = chunker_service.chunk_pages(pages)
        if not chunks:
            loop.run_until_complete(
                vector_store_service.update_document_status(
                    document_id,
                    'failed',
                    page_count=len(pages),
                    error_message="Document text was extracted, but no chunks could be generated.",
                )
            )
            return False

        # Embed
        texts = [chunk.content for chunk in chunks]
        embeddings = embedder_service.embed_batch(texts)

        # Store
        metadata = {
            "filename": filename,
            "uploader": uploader,
        }
        loop.run_until_complete(
            vector_store_service.store_chunks(document_id, chunks, embeddings, metadata)
        )

        # Mark ready
        loop.run_until_complete(
            vector_store_service.update_document_status(
                document_id,
                'ready',
                chunk_count=len(chunks),
                page_count=len(pages)
            )
        )

        return True

    except Exception as e:
        print(f"Worker Error for doc {document_id}: {e}")
        loop.run_until_complete(
            vector_store_service.update_document_status(
                document_id,
                'failed',
                error_message=str(e),
            )
        )
        # Clean up file on failure if needed
        raise self.retry(exc=e, countdown=60)
