"""
Pydantic schemas for API request/response models.
"""
from pydantic import BaseModel, Field
from typing import Optional
from datetime import datetime


# -- Ingestion --

class IngestRequest(BaseModel):
    document_id: str
    team_id: str
    filename: str
    uploaded_by: str


class IngestResponse(BaseModel):
    document_id: str
    status: str
    chunk_count: int = 0
    message: str = ""


# -- Query --

class QueryRequest(BaseModel):
    query: str
    team_id: str
    model: str = "gemini"
    filters: Optional[dict] = None
    history: Optional[list] = None
    top_k: int = 10


class Citation(BaseModel):
    document_id: str
    document_name: str
    page_number: Optional[int] = None
    chunk_index: int
    content: str
    score: float


class QueryResponse(BaseModel):
    answer: str
    citations: list[Citation] = []
    model: str


# -- Summarize --

class SummarizeRequest(BaseModel):
    document_id: str
    model: str = "gemini"


class SummarizeResponse(BaseModel):
    document_id: str
    summary: str
    model: str


# -- Compare --

class CompareRequest(BaseModel):
    document_id_1: str
    document_id_2: str
    model: str = "gemini"


class CompareResponse(BaseModel):
    comparison: str
    model: str


# -- Health --

class HealthResponse(BaseModel):
    status: str
    version: str = "1.0.0"
    embedding_model: str = ""
    timestamp: datetime = Field(default_factory=datetime.utcnow)
