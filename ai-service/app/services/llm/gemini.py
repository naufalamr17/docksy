"""
Google Gemini LLM provider.
"""
from typing import AsyncGenerator, Optional
from app.services.llm.base import BaseLLM
from app.config import get_settings

settings = get_settings()


class GeminiLLM(BaseLLM):
    """Google Gemini API integration."""

    def __init__(self):
        import os
        import google.generativeai as genai

        api_key = settings.gemini_api_key
        if not api_key:
            raise ValueError("GEMINI_API_KEY is not set in .env")

        # Force-set GOOGLE_API_KEY env var (SDK checks this independently)
        os.environ["GOOGLE_API_KEY"] = api_key
        genai.configure(api_key=api_key)
        self.model = genai.GenerativeModel("gemini-2.0-flash")

    async def generate(
        self,
        prompt: str,
        context: list[dict],
        history: Optional[list[dict]] = None,
        stream: bool = True,
    ) -> AsyncGenerator[str, None]:
        full_prompt = self._build_full_prompt(prompt, context, history)

        if stream:
            response = self.model.generate_content(full_prompt, stream=True)
            for chunk in response:
                if chunk.text:
                    yield chunk.text
        else:
            response = self.model.generate_content(full_prompt)
            yield response.text

    async def summarize(self, chunks: list[dict]) -> str:
        context_text = self._build_context_prompt(chunks)
        prompt = f"""Please provide a comprehensive summary of the following document content.
Include key points, main themes, and important details.

DOCUMENT CONTENT:
{context_text}

SUMMARY:"""
        response = self.model.generate_content(prompt)
        return response.text

    async def compare(self, chunks_1: list[dict], chunks_2: list[dict]) -> str:
        context_1 = self._build_context_prompt(chunks_1)
        context_2 = self._build_context_prompt(chunks_2)
        prompt = f"""Compare the following two documents. Identify:
1. Key similarities
2. Key differences
3. Unique content in each document
4. Overall assessment

DOCUMENT 1:
{context_1}

DOCUMENT 2:
{context_2}

COMPARISON:"""
        response = self.model.generate_content(prompt)
        return response.text
