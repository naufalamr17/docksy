# Docksy

Docksy is a document intelligence workspace for internal teams. It combines a Laravel web app, a FastAPI AI service, PostgreSQL with pgvector, and Redis so teams can upload files, search semantically, and chat with grounded answers from their own knowledge base.

## Quick Start

### 1. Start the shared infrastructure

Copy the root environment file and boot the Docker stack:

```bash
cp .env.example .env
docker compose up -d --build
```

This starts PostgreSQL, Redis, the Docksy AI service, and the background worker.

### 2. Start the Laravel web app

```bash
cd web
cp .env.example .env
composer install
npm install
npm run build
php artisan key:generate
php artisan migrate
php artisan serve
```

## Architecture

Docksy is split into two major application layers:

- Laravel 11 for authentication, document management, teams, and conversation history
- FastAPI plus Celery for embeddings, ingestion, vector search, and model orchestration

For a deeper system overview, see [architecture.md](architecture.md).

## Environment Layout

The project uses three environment files so shared infrastructure and app-specific settings stay separate:

1. Root `.env` for Docker, shared database settings, Redis, and provider keys
2. `web/.env` for Laravel settings, app identity, and AI service connectivity
3. `ai-service/.env` for the Python service, embeddings, OCR, and model defaults

## Core Stack

- Laravel 11 and Blade for the application shell
- FastAPI and Celery for AI workloads
- PostgreSQL 16 plus `pgvector` for metadata and embeddings
- Redis for queueing and cache
- OpenRouter, Gemini, Qwen, and OpenAI integrations

## Deployment

Production notes for VPS and Azure-style setups live in [deployment_guide.md](deployment_guide.md).

## License

Internal enterprise use.
