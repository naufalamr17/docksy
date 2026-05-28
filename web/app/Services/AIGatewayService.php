<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AIGatewayService
{
    private string $baseUrl;
    private int $retryAttempts = 5;
    private int $retryDelayMs = 1500;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.ai.url', 'http://127.0.0.1:8100'), '/');
    }

    /**
     * Send a document for ingestion to the AI service.
     */
    public function ingestDocument(Document $document): array
    {
        try {
            $filePath = Storage::disk('local')->path($document->storage_path);

            $response = $this->requestWithRetry(
                fn () => Http::timeout(300)
                    ->attach('file', file_get_contents($filePath), $document->original_name)
                    ->post("{$this->baseUrl}/ingest", [
                        'document_id' => $document->id,
                        'team_id' => $document->team_id,
                        'filename' => $document->original_name,
                        'uploaded_by' => $document->uploaded_by,
                    ]),
                'ingestion',
                ['document_id' => $document->id]
            );

            if ($response->successful()) {
                $document->update(['status' => 'processing']);
                return $response->json();
            }

            Log::error('AI ingestion failed', [
                'document_id' => $document->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $document->update([
                'status' => 'failed',
                'error_message' => 'AI service returned error: ' . $response->status(),
            ]);

            return ['error' => 'Ingestion failed'];
        } catch (\Exception $e) {
            Log::error('AI ingestion exception', [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);

            $document->update([
                'status' => 'failed',
                'error_message' => 'Failed to connect to AI service: ' . $e->getMessage(),
            ]);

            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Query the AI service with streaming.
     */
    public function queryStream(
        string $query,
        string $teamId,
        string $model = 'gemini',
        ?array $filters = null,
        array $history = [],
    ): \Generator {
        try {
            $response = $this->requestWithRetry(
                fn () => Http::timeout(120)
                    ->withOptions(['stream' => true])
                    ->post("{$this->baseUrl}/query", [
                        'query' => $query,
                        'team_id' => $teamId,
                        'model' => $model,
                        'filters' => $filters,
                        'history' => $history,
                    ]),
                'query',
                ['team_id' => $teamId, 'model' => $model]
            );
        } catch (\Throwable $e) {
            Log::error('AI query request failed', [
                'team_id' => $teamId,
                'model' => $model,
                'error' => $e->getMessage(),
            ]);

            yield ['type' => 'error', 'text' => 'Failed to connect to AI service: ' . $e->getMessage()];
            return;
        }

        // Check if there was an immediate server error
        if ($response->status() !== 200) {
            $errorData = $response->json();
            if (!is_array($errorData)) {
                $errorData = [];
            }
            $detail = $errorData['detail'] ?? 'Internal AI Server Error';
            $traceback = $errorData['traceback'] ?? '';
            
            $text = "AI Service Error ({$response->status()}): {$detail}";
            if ($traceback) {
                // Limit traceback length for UI
                $text .= "\n\nTraceback:\n" . substr($traceback, 0, 500) . "...";
            }
            
            yield ['type' => 'error', 'text' => $text];
            return;
        }

        $body = $response->getBody();

        $buffer = '';
        while (!$body->eof()) {
            $buffer .= $body->read(1024);
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);

                $line = trim($line);
                if (str_starts_with($line, 'data: ')) {
                    $data = json_decode(substr($line, 6), true);
                    if ($data) {
                        yield $data;
                    }
                }
            }
        }
    }

    /**
     * Summarize a document.
     */
    public function summarizeDocument(string $documentId, string $model = 'gemini'): array
    {
        $response = $this->requestWithRetry(
            fn () => Http::timeout(120)
                ->post("{$this->baseUrl}/summarize", [
                    'document_id' => $documentId,
                    'model' => $model,
                ]),
            'summarize',
            ['document_id' => $documentId, 'model' => $model]
        );

        return $response->json();
    }

    /**
     * Compare two documents.
     */
    public function compareDocuments(string $docId1, string $docId2, string $model = 'gemini'): array
    {
        $response = $this->requestWithRetry(
            fn () => Http::timeout(120)
                ->post("{$this->baseUrl}/compare", [
                    'document_id_1' => $docId1,
                    'document_id_2' => $docId2,
                    'model' => $model,
                ]),
            'compare',
            ['document_id_1' => $docId1, 'document_id_2' => $docId2, 'model' => $model]
        );

        return $response->json();
    }

    /**
     * Delete chunks for a document.
     */
    public function deleteDocumentChunks(string $documentId): void
    {
        try {
            $this->requestWithRetry(
                fn () => Http::timeout(30)->delete("{$this->baseUrl}/documents/{$documentId}/chunks"),
                'delete chunks',
                ['document_id' => $documentId]
            );
        } catch (\Exception $e) {
            Log::warning('Failed to delete AI chunks', [
                'document_id' => $documentId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Health check.
     */
    public function healthCheck(): array
    {
        try {
            $response = $this->requestWithRetry(
                fn () => Http::timeout(5)->get("{$this->baseUrl}/health"),
                'health check'
            );
            return $response->json();
        } catch (\Exception $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage()];
        }
    }

    private function requestWithRetry(callable $request, string $action, array $context = [])
    {
        $attempt = 0;

        while ($attempt < $this->retryAttempts) {
            $attempt++;

            try {
                return $request();
            } catch (Throwable $e) {
                if (!$this->shouldRetry($e) || $attempt >= $this->retryAttempts) {
                    throw $e;
                }

                Log::warning('AI service request failed, retrying', [
                    'action' => $action,
                    'attempt' => $attempt,
                    'retry_attempts' => $this->retryAttempts,
                    'delay_ms' => $this->retryDelayMs,
                    'error' => $e->getMessage(),
                    ...$context,
                ]);

                usleep($this->retryDelayMs * 1000);
            }
        }

        throw new \RuntimeException("AI service {$action} failed after {$this->retryAttempts} attempts.");
    }

    private function shouldRetry(Throwable $e): bool
    {
        $message = $e->getMessage();

        foreach ([
            'Connection refused',
            "Couldn't connect to server",
            'cURL error 7',
            'cURL error 28',
            'cURL error 52',
            'Empty reply from server',
            'Operation timed out',
        ] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }
}
