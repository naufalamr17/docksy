"""
Qwen LLM provider (via OpenAI-compatible API).
"""
from typing import AsyncGenerator, Optional
import httpx
from app.services.llm.base import BaseLLM
from app.config import get_settings

settings = get_settings()


class QwenLLM(BaseLLM):
    """Qwen API integration via DashScope/OpenAI-compatible endpoint."""

    def __init__(self):
        self.api_key = settings.qwen_api_key
        self.base_url = "https://dashscope.aliyuncs.com/compatible-mode/v1"
        self.model_name = "qwen-plus"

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

        async with httpx.AsyncClient() as client:
            if stream:
                async with client.stream(
                    "POST",
                    f"{self.base_url}/chat/completions",
                    json={
                        "model": self.model_name,
                        "messages": messages,
                        "stream": True,
                        "temperature": 0.7,
                    },
                    headers={
                        "Authorization": f"Bearer {self.api_key}",
                        "Content-Type": "application/json",
                    },
                    timeout=120,
                ) as response:
                    async for line in response.aiter_lines():
                        if line.startswith("data: ") and line != "data: [DONE]":
                            import json
                            data = json.loads(line[6:])
                            delta = data.get("choices", [{}])[0].get("delta", {})
                            content = delta.get("content", "")
                            if content:
                                yield content
            else:
                response = await client.post(
                    f"{self.base_url}/chat/completions",
                    json={
                        "model": self.model_name,
                        "messages": messages,
                        "temperature": 0.7,
                    },
                    headers={
                        "Authorization": f"Bearer {self.api_key}",
                        "Content-Type": "application/json",
                    },
                    timeout=120,
                )
                data = response.json()
                yield data["choices"][0]["message"]["content"]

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
