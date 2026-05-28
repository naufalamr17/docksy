"""
Abstract base class for LLM providers.
"""
from abc import ABC, abstractmethod
from typing import AsyncGenerator, Optional


class BaseLLM(ABC):
    """Abstract LLM interface for multi-model support."""

    @abstractmethod
    async def generate(
        self,
        prompt: str,
        context: list[dict],
        history: Optional[list[dict]] = None,
        stream: bool = True,
    ) -> AsyncGenerator[str, None]:
        """Generate a response given prompt and context chunks.
        
        Args:
            prompt: User's query
            context: List of relevant chunk dicts with 'content', 'document_name', 'page_number'
            history: Previous conversation messages
            stream: Whether to stream the response
            
        Yields:
            Text chunks of the response
        """
        pass

    @abstractmethod
    async def summarize(self, chunks: list[dict]) -> str:
        """Summarize document content from chunks."""
        pass

    @abstractmethod
    async def compare(self, chunks_1: list[dict], chunks_2: list[dict]) -> str:
        """Compare two documents based on their chunks."""
        pass

    def _build_system_prompt(self) -> str:
        """Build the system prompt for Docksy."""
        return """You are Docksy, an intelligent document assistant. Your role is to answer questions based on the provided document context.

RULES:
1. Answer ONLY based on the provided context. If the context doesn't contain relevant information, say so clearly.
2. Always cite your sources using the format [Document: filename, Page: X].
3. Be precise and thorough in your answers.
4. If multiple documents provide relevant information, synthesize across them.
5. Format your response with clear structure using markdown when appropriate.
6. For numerical data or comparisons, use tables when helpful.
7. Use conversation history to understand follow-up questions, pronouns, and references like "that section" or "continue".
8. Treat conversation history as guidance for intent, but never present it as evidence unless it is supported by the retrieved document context."""

    def _build_context_prompt(self, context: list[dict]) -> str:
        """Build the context section of the prompt."""
        context_parts = []
        for i, chunk in enumerate(context, 1):
            doc_name = chunk.get("document_name", "Unknown")
            page = chunk.get("page_number", "N/A")
            content = chunk.get("content", "")
            context_parts.append(
                f"--- Source {i} [Document: {doc_name}, Page: {page}] ---\n{content}"
            )
        return "\n\n".join(context_parts)

    def _build_full_prompt(
        self,
        query: str,
        context: list[dict],
        history: Optional[list[dict]] = None,
    ) -> str:
        """Build the full prompt with context and history."""
        system = self._build_system_prompt()
        context_text = self._build_context_prompt(context)

        history_text = ""
        if history:
            history_parts = []
            for msg in history[-10:]:  # Last 10 messages
                role = msg.get("role", "user")
                content = msg.get("content", "")
                label = "User" if role == "user" else "Assistant"
                history_parts.append(f"{label}: {content}")
            history_text = "CONVERSATION HISTORY:\n" + "\n".join(history_parts)

        return f"""{system}

DOCUMENT CONTEXT:
{context_text}

{history_text}

USER QUESTION: {query}

Please provide a comprehensive answer based on the document context above. Use the conversation history only to maintain continuity, and include citations."""
