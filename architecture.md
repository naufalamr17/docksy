# System Architecture: Docksy

Docksy is a document intelligence platform that uses retrieval-augmented generation to answer questions against internal files with grounded context.

## 1. High-Level Architecture

```mermaid
graph TD
    User([User Browser]) <--> Laravel[Laravel Web App]
    Laravel <--> PG[(PostgreSQL + pgvector)]
    Laravel <--> Redis[(Redis Cache and Queue)]
    Laravel -- REST API --> FastAPI[Docksy AI Service]
    FastAPI <--> Embedder[Sentence Transformers]
    FastAPI <--> LLM[OpenRouter / Gemini / OpenAI / Qwen]
    FastAPI <--> PG
```

## 2. Core Components

### Laravel web app

- Handles authentication, teams, documents, and conversation history
- Renders the Blade-based Docksy interface
- Proxies AI operations through `AIGatewayService`

### Docksy AI service

- Runs on FastAPI for ingestion, summarization, comparison, and question answering
- Generates embeddings and performs vector search
- Streams grounded responses back to the web app

### PostgreSQL plus pgvector

- Stores document metadata and chunk embeddings
- Uses cosine similarity search for retrieval
- Keeps vector dimensions aligned with the embedding model

### Redis and worker queue

- Backs Celery for ingestion tasks
- Supports caching and async processing

## 3. Chat Query Flow

```mermaid
sequenceDiagram
    participant U as User
    participant L as Laravel
    participant F as FastAPI
    participant V as Vector DB
    participant A as AI Provider

    U->>L: Send question
    L->>F: POST /query
    F->>F: Create query embedding
    F->>V: Similarity search
    V-->>F: Relevant chunks
    F->>A: Prompt plus document context
    A-->>F: Stream answer
    F-->>L: SSE response
    L-->>U: Render grounded answer
```

## 4. Environment Strategy

- Root `.env` stores shared Docker and infrastructure settings
- `web/.env` stores Laravel-specific application settings
- `ai-service/.env` stores AI provider, embedding, and OCR settings
