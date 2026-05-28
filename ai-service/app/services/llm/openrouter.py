"""
OpenRouter LLM provider.
"""
from typing import AsyncGenerator, Optional
from app.services.llm.base import BaseLLM
from app.config import get_settings

settings = get_settings()

class OpenRouterLLM(BaseLLM):
    """OpenRouter API integration."""

    def __init__(self):
        from openai import AsyncOpenAI
        self.client = AsyncOpenAI(
            base_url="https://openrouter.ai/api/v1",
            api_key=settings.openrouter_api_key,
        )
        self.model_name = settings.openrouter_model

    async def generate(
        self,
        prompt: str,
        context: list[dict],
        history: Optional[list[dict]] = None,
        stream: bool = True,
    ) -> AsyncGenerator[str, None]:
        full_prompt = self._build_full_prompt(prompt, context, history)

        messages = [
            {"role": "system", "content": self._build_system_prompt()},
            {"role": "user", "content": full_prompt},
        ]

        # Use OpenRouter specific headers if needed
        extra_headers = {
            "HTTP-Referer": "http://localhost",
            "X-Title": "Docksy",
        }

        if stream:
            try:
                response = await self.client.chat.completions.create(
                    model=self.model_name,
                    messages=messages,
                    stream=True,
                    temperature=0.7,
                    extra_headers=extra_headers
                )
                async for chunk in response:
                    if not chunk.choices:
                        continue
                    delta = chunk.choices[0].delta
                    if delta.content:
                        yield delta.content
            except Exception as e:
                import logging
                logging.error(f"OpenRouter streaming error: {e}")
                yield f"\n\n[Error from AI Provider]: {str(e)}"
        else:
            try:
                response = await self.client.chat.completions.create(
                    model=self.model_name,
                    messages=messages,
                    temperature=0.7,
                    extra_headers=extra_headers
                )
                yield response.choices[0].message.content
            except Exception as e:
                import logging
                logging.error(f"OpenRouter error: {e}")
                yield f"Error from AI Provider: {str(e)}"

    async def summarize(self, chunks: list[dict]) -> str:
        result = []
        async for text in self.generate(
            "Provide a comprehensive summary of this document.",
            chunks,
            stream=False,
        ):
            result.append(text)
        return "".join(result)

    async def compare(self, chunks_1: list[dict], chunks_2: list[dict]) -> str:
        combined_context = chunks_1 + chunks_2
        result = []
        async for text in self.generate(
            "Compare these two documents. Identify similarities, differences, and unique content.",
            combined_context,
            stream=False,
        ):
            result.append(text)
        return "".join(result)
