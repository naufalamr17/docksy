"""
Text chunking service with token-based splitting and overlap.
"""
import re
from typing import Optional
from app.config import get_settings

settings = get_settings()


class TextChunk:
    """Represents a chunk of text with metadata."""
    def __init__(
        self,
        content: str,
        chunk_index: int,
        page_number: Optional[int] = None,
        token_count: int = 0,
    ):
        self.content = content
        self.chunk_index = chunk_index
        self.page_number = page_number
        self.token_count = token_count


class ChunkingService:
    """Split text into overlapping chunks based on token count."""

    def __init__(
        self,
        chunk_size: int = None,
        chunk_overlap: int = None,
    ):
        self.chunk_size = chunk_size or settings.chunk_size
        self.chunk_overlap = chunk_overlap or settings.chunk_overlap

    def chunk_pages(self, pages: list) -> list[TextChunk]:
        """Chunk a list of ExtractedPage objects."""
        all_chunks = []
        chunk_index = 0

        for page in pages:
            page_chunks = self._split_text(
                text=page.text,
                page_number=page.page_number,
                start_index=chunk_index,
            )
            all_chunks.extend(page_chunks)
            chunk_index += len(page_chunks)

        return all_chunks

    def _split_text(
        self,
        text: str,
        page_number: int,
        start_index: int = 0,
    ) -> list[TextChunk]:
        """Split text into chunks with overlap."""
        if not text.strip():
            return []

        # Split into sentences first for cleaner boundaries
        sentences = self._split_into_sentences(text)
        chunks = []
        current_tokens = []
        current_count = 0

        for sentence in sentences:
            sentence_tokens = self._estimate_tokens(sentence)

            if current_count + sentence_tokens > self.chunk_size and current_tokens:
                # Save current chunk
                chunk_text = " ".join(current_tokens)
                chunks.append(TextChunk(
                    content=chunk_text,
                    chunk_index=start_index + len(chunks),
                    page_number=page_number,
                    token_count=current_count,
                ))

                # Keep overlap
                overlap_tokens = []
                overlap_count = 0
                for token in reversed(current_tokens):
                    t_count = self._estimate_tokens(token)
                    if overlap_count + t_count > self.chunk_overlap:
                        break
                    overlap_tokens.insert(0, token)
                    overlap_count += t_count

                current_tokens = overlap_tokens
                current_count = overlap_count

            current_tokens.append(sentence)
            current_count += sentence_tokens

        # Don't forget the last chunk
        if current_tokens:
            chunk_text = " ".join(current_tokens)
            chunks.append(TextChunk(
                content=chunk_text,
                chunk_index=start_index + len(chunks),
                page_number=page_number,
                token_count=current_count,
            ))

        return chunks

    def _split_into_sentences(self, text: str) -> list[str]:
        """Split text into sentences using regex."""
        # Split on sentence-ending punctuation followed by space/newline
        sentences = re.split(r'(?<=[.!?])\s+|\n{2,}', text)
        return [s.strip() for s in sentences if s.strip()]

    def _estimate_tokens(self, text: str) -> int:
        """Estimate token count (rough: ~4 chars per token for English)."""
        return max(1, len(text) // 4)
