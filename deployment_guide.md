# Deployment Guide: Docksy on Azure VPS

This guide outlines a simple production deployment flow for Docksy using Docker for the shared infrastructure and Laravel on the host machine.

## Prerequisites

- Azure VM with at least 2 vCPUs and 4 GB RAM
- Docker and Docker Compose installed
- PHP, Composer, Node.js, and npm available for the Laravel app

## 1. Start the Docker services

Clone the repository and enter the project folder:

```bash
git clone https://your-repo-url.git /home/username/docksy
cd /home/username/docksy
```

Create a production root `.env` based on `.env.example`, then set the real secrets:

```env
DB_PASSWORD=your_secure_password
OPENROUTER_API_KEY=sk-or-v1-...
```

Start the services:

```bash
docker compose up -d --build
```

This launches:

- PostgreSQL with pgvector
- Redis
- Docksy AI Service on port `8100`
- Celery worker for background document processing

## 2. Deploy the Laravel web app

Inside `web/.env`, point Laravel to the same database credentials and the AI service:

```env
DB_HOST=127.0.0.1
DB_CONNECTION=pgsql
AI_SERVICE_URL=http://127.0.0.1:8100
```

Install dependencies and build the frontend:

```bash
cd web
composer install --optimize-autoloader --no-dev
npm install
npm run build
php artisan migrate --force
php artisan optimize
```

Then serve Laravel with your preferred stack such as Nginx plus PHP-FPM, Apache, or cPanel.

## 3. Networking and security

- Allow inbound ports `80` and `443`
- Do not expose `5432`, `6379`, or `8100` publicly
- Keep the AI service reachable only from the app server or local Docker bridge

## Troubleshooting

Check running containers:

```bash
docker ps
```

Follow AI service logs:

```bash
docker logs -f docksy_ai_service
```

If you need to repair the vector column dimension manually:

```bash
docker exec -it docksy_postgres psql -U your_user -d your_db -c "ALTER TABLE document_chunks ALTER COLUMN embedding TYPE vector(384);"
```
