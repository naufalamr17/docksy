"""
Embedding generation service using sentence-transformers.
"""
import numpy as np
from typing import Optional
from app.config import get_settings

settings = get_settings()

# Singleton model instance
_model = None
_model_name = None


class EmbeddingService:
    """Generate embeddings for text using sentence-transformers."""

    async def load_model(self):
        """Load the embedding model (called at startup)."""
        global _model, _model_name

        if _model is not None and _model_name == settings.embedding_model:
            return

        from sentence_transformers import SentenceTransformer
        print(f"Loading embedding model: {settings.embedding_model}")
        _model = SentenceTransformer(settings.embedding_model)
        _model_name = settings.embedding_model
        print(f"Model loaded: {settings.embedding_model} (dim={settings.embedding_dimension})")

    def embed_text(self, text: str) -> list[float]:
        """Generate embedding for a single text."""
        global _model
        if _model is None:
            raise RuntimeError("Embedding model not loaded. Call load_model() first.")

        embedding = _model.encode(text, normalize_embeddings=True)
        return embedding.tolist()

    def embed_batch(self, texts: list[str], batch_size: int = 32) -> list[list[float]]:
        """Generate embeddings for a batch of texts."""
        global _model
        if _model is None:
            raise RuntimeError("Embedding model not loaded. Call load_model() first.")

        embeddings = _model.encode(
            texts,
            normalize_embeddings=True,
            batch_size=batch_size,
            show_progress_bar=True,
        )
        return embeddings.tolist()

    def get_dimension(self) -> int:
        """Get the embedding dimension."""
        return settings.embedding_dimension
