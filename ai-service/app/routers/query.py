"""
Router for Docksy queries and text generation.
"""
from fastapi import APIRouter, HTTPException
from fastapi.responses import StreamingResponse
import json

from app.models.schemas import QueryRequest, SummarizeRequest, CompareRequest, SummarizeResponse, CompareResponse
from app.services.embedder import EmbeddingService
from app.services.vector_store import VectorStoreService
from app.services.llm.gemini import GeminiLLM
from app.services.llm.qwen import QwenLLM
from app.services.llm.openai_llm import OpenAILLM
from app.services.llm.openrouter import OpenRouterLLM

router = APIRouter()

embedder = EmbeddingService()
vector_store = VectorStoreService()


def get_llm(model_name: str):
    """Factory for LLM providers."""
    if model_name == "gemini":
        return GeminiLLM()
    elif model_name == "qwen":
        return QwenLLM()
    elif model_name == "openai":
        return OpenAILLM()
    elif model_name == "openrouter":
        return OpenRouterLLM()
    else:
        # Fallback to default
        return GeminiLLM()


def build_retrieval_query(query: str, history: list[dict] | None) -> str:
    """Blend recent conversation context into retrieval for follow-up questions."""
    if not history:
        return query

    history_parts = []
    for msg in history[-6:]:
        role = (msg.get("role") or "user").strip().lower()
        content = " ".join((msg.get("content") or "").split())
        if not content:
            continue

        label = "Previous user request" if role == "user" else "Previous assistant answer"
        history_parts.append(f"{label}: {content}")

    if not history_parts:
        return query

    return "\n".join([
        "Use the recent conversation to resolve references in the current question.",
        *history_parts,
        f"Current user question: {query}",
    ])


@router.post("/query")
async def query_stream(request: QueryRequest):
    """Perform a Docksy query and stream the response via SSE."""

    # 1. Embed query
    retrieval_query = build_retrieval_query(request.query, request.history)
    query_embedding = embedder.embed_text(retrieval_query)

    # 2. Vector search
    results = await vector_store.similarity_search(
        query_embedding=query_embedding,
        team_id=request.team_id,
        top_k=request.top_k,
        filters=request.filters,
    )

    # Create citations to send back
    citations = [
        {
            "document_id": r["document_id"],
            "document_name": r["document_name"],
            "page_number": r["page_number"],
            "chunk_index": r["chunk_index"],
            "content": r["content"][:200] + "...",  # snippet
            "score": r["score"],
        }
        for r in results
    ]

    llm = get_llm(request.model)

    async def generate_response():
        try:
            # First send the citations
            yield f"data: {json.dumps({'type': 'citations', 'data': citations})}\n\n"

            # Then stream the text
            async for chunk in llm.generate(
                prompt=request.query,
                context=results,
                history=request.history,
                stream=True
            ):
                yield f"data: {json.dumps({'type': 'text', 'data': chunk})}\n\n"

        except Exception as e:
            import traceback
            error_trace = traceback.format_exc()
            print(f"Streaming error: {e}\n{error_trace}")
            yield f"data: {json.dumps({'type': 'error', 'data': str(e)})}\n\n"

    return StreamingResponse(
        generate_response(),
        media_type="text/event-stream"
    )


@router.post("/summarize", response_model=SummarizeResponse)
async def summarize(request: SummarizeRequest):
    """Summarize a document using its chunks."""
    chunks = await vector_store.get_document_chunks(request.document_id)
    if not chunks:
        raise HTTPException(status_code=404, detail="Document chunks not found")

    llm = get_llm(request.model)
    summary = await llm.summarize(chunks)

    return SummarizeResponse(
        document_id=request.document_id,
        summary=summary,
        model=request.model
    )


@router.post("/compare", response_model=CompareResponse)
async def compare(request: CompareRequest):
    """Compare two documents using their chunks."""
    chunks_1 = await vector_store.get_document_chunks(request.document_id_1)
    chunks_2 = await vector_store.get_document_chunks(request.document_id_2)

    if not chunks_1 or not chunks_2:
        raise HTTPException(status_code=404, detail="One or both document's chunks not found")

    llm = get_llm(request.model)
    comparison = await llm.compare(chunks_1, chunks_2)

    return CompareResponse(
        comparison=comparison,
        model=request.model
    )
