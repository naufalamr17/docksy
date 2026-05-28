"""
Docksy AI Service configuration.
"""
from pydantic_settings import BaseSettings
from functools import lru_cache


class Settings(BaseSettings):
    # App
    app_name: str = "Docksy AI Service"
    debug: bool = True

    # Database
    database_url: str = "postgresql+asyncpg://docksy_user:docksy_secret@localhost:5432/docksy_db"
    database_url_sync: str = "postgresql://docksy_user:docksy_secret@localhost:5432/docksy_db"

    # Redis
    redis_url: str = "redis://localhost:6379/0"

    # Embedding
    embedding_model: str = "sentence-transformers/all-MiniLM-L6-v2"
    embedding_dimension: int = 384  # 384 for MiniLM, 1024 for bge-m3
    # For production, use: BAAI/bge-m3 with dimension 1024

    # Chunking
    chunk_size: int = 800  # tokens
    chunk_overlap: int = 100  # tokens

    # Vector Search
    top_k: int = 10

    # LLM API Keys
    gemini_api_key: str = ""
    qwen_api_key: str = ""
    openai_api_key: str = ""
    openrouter_api_key: str = ""
    openrouter_model: str = "google/gemini-2.0-flash-exp:free"
    default_llm_model: str = "gemini"

    # Tesseract OCR path (Windows)
    tesseract_path: str = r"C:\Program Files\Tesseract-OCR\tesseract.exe"

    class Config:
        env_file = ".env"
        env_file_encoding = "utf-8"


@lru_cache()
def get_settings() -> Settings:
    return Settings()
