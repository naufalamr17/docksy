"""
OpenAI LLM provider.
"""
from typing import AsyncGenerator, Optional
from app.services.llm.base import BaseLLM
from app.config import get_settings

settings = get_settings()


class OpenAILLM(BaseLLM):
    """OpenAI API integration."""

    def __init__(self):
        from openai import AsyncOpenAI
        self.client = AsyncOpenAI(api_key=settings.openai_api_key)
        self.model_name = "gpt-4o-mini"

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

        if stream:
            response = await self.client.chat.completions.create(
                model=self.model_name,
                messages=messages,
                stream=True,
                temperature=0.7,
            )
            async for chunk in response:
                delta = chunk.choices[0].delta
                if delta.content:
                    yield delta.content
        else:
            response = await self.client.chat.completions.create(
                model=self.model_name,
                messages=messages,
                temperature=0.7,
            )
            yield response.choices[0].message.content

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
