"""
Docksy AI Service - main FastAPI application.
"""
from fastapi import FastAPI, Request
from fastapi.responses import JSONResponse
from fastapi.middleware.cors import CORSMiddleware
from contextlib import asynccontextmanager
import traceback
import sys

from app.config import get_settings
from app.database import engine, create_tables
from app.routers import ingest, query, health


@asynccontextmanager
async def lifespan(app: FastAPI):
    """Startup and shutdown events."""
    # Startup
    settings = get_settings()
    print(f"Starting {settings.app_name}")
    await create_tables()

    # Pre-load embedding model
    from app.services.embedder import EmbeddingService
    embedder = EmbeddingService()
    await embedder.load_model()
    print("Embedding model loaded")

    yield

    # Shutdown
    await engine.dispose()
    print("Shutting down")


app = FastAPI(
    title="Docksy AI Service",
    description="Document intelligence engine for grounded question answering",
    version="1.0.0",
    lifespan=lifespan,
)

# CORS
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost:3000", "http://localhost:8000"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Exception Handler
@app.exception_handler(Exception)
async def global_exception_handler(request: Request, exc: Exception):
    error_trace = traceback.format_exc()
    print(f"Global error caught: {exc}\n{error_trace}")
    
    return JSONResponse(
        status_code=500,
        content={
            "detail": str(exc),
            "type": type(exc).__name__,
            "traceback": error_trace if get_settings().debug else None
        },
    )

# Register routers
app.include_router(health.router, tags=["Health"])
app.include_router(ingest.router, prefix="/ingest", tags=["Ingestion"])
app.include_router(query.router, tags=["Query"])
