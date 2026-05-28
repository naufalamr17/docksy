<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\AIGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function __construct(
        private AIGatewayService $aiGateway
    ) {}

    /**
     * List user's conversations.
     */
    public function index(Request $request): JsonResponse
    {
        $conversations = Conversation::where('user_id', $request->user()->id)
            ->with('latestMessage')
            ->orderBy('updated_at', 'desc')
            ->paginate($request->get('per_page', 30));

        return response()->json($conversations);
    }

    /**
     * Create a new conversation.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'model' => 'sometimes|string|in:gemini,qwen,openai,openrouter',
            'filters' => 'sometimes|array',
            'filters.document_ids' => 'sometimes|array',
            'filters.document_ids.*' => 'uuid|exists:documents,id',
            'filters.folder_ids' => 'sometimes|array',
            'filters.folder_ids.*' => 'uuid|exists:folders,id',
        ]);

        $conversation = Conversation::create([
            'title' => $validated['title'] ?? 'New Conversation',
            'user_id' => $request->user()->id,
            'team_id' => $request->user()->team_id,
            'model' => $validated['model'] ?? config('services.ai.default_model', 'gemini'),
            'filters' => $validated['filters'] ?? null,
        ]);

        return response()->json(['conversation' => $conversation], 201);
    }

    /**
     * Get conversation with messages.
     */
    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($request, $conversation);

        $conversation->load('messages');

        return response()->json(['conversation' => $conversation]);
    }

    /**
     * Update conversation (title, model, filters).
     */
    public function update(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($request, $conversation);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'model' => 'sometimes|string|in:gemini,qwen,openai,openrouter',
            'filters' => 'sometimes|array',
        ]);

        $conversation->update($validated);

        return response()->json(['conversation' => $conversation]);
    }

    /**
     * Delete a conversation.
     */
    public function destroy(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($request, $conversation);
        $conversation->delete();

        return response()->json(['message' => 'Conversation deleted']);
    }

    /**
     * Send a message and get AI response (streaming).
     */
    public function sendMessage(Request $request, Conversation $conversation): StreamedResponse
    {
        $this->authorizeAccess($request, $conversation);

        $validated = $request->validate([
            'content' => 'required|string|max:10000',
        ]);

        // Save user message
        $userMessage = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $validated['content'],
        ]);

        // Auto-generate title from first message
        if ($conversation->title === 'New Conversation') {
            $conversation->update([
                'title' => Str::limit($validated['content'], 60),
            ]);
        }

        $conversation->touch();

        AuditLog::log('chat.query', 'conversation', $conversation->id, [
            'query_length' => strlen($validated['content']),
        ]);

        // Build conversation history for context
        $history = $conversation->messages()
            ->where('id', '!=', $userMessage->id)
            ->reorder('created_at', 'desc')
            ->take(20)
            ->get()
            ->reverse()
            ->values()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])
            ->toArray();

        // Stream response from AI service
        return response()->stream(function () use ($conversation, $validated, $history) {
            $fullResponse = '';
            $citations = [];

            try {
                $stream = $this->aiGateway->queryStream(
                    query: $validated['content'],
                    teamId: $conversation->team_id,
                    model: $conversation->model,
                    filters: $conversation->filters,
                    history: $history,
                );

                foreach ($stream as $chunk) {
                    if (isset($chunk['type']) && $chunk['type'] === 'citations') {
                        $citations = $chunk['data'];
                        $this->streamEvent(['type' => 'citations', 'data' => $citations]);
                    } elseif (isset($chunk['type']) && $chunk['type'] === 'error') {
                        $errorText = $chunk['data'] ?? $chunk['text'] ?? 'Unknown AI error';
                        $this->streamEvent(['type' => 'error', 'data' => $errorText]);
                    } else {
                        $text = $chunk['data'] ?? $chunk['text'] ?? '';
                        $fullResponse .= $text;
                        $this->streamEvent(['type' => 'text', 'data' => $text]);
                    }
                }

                // Save assistant message
                Message::create([
                    'conversation_id' => $conversation->id,
                    'role' => 'assistant',
                    'content' => $fullResponse,
                    'citations' => $citations ?: null,
                ]);

                $this->streamEvent(['type' => 'done']);
            } catch (\Throwable $e) {
                Log::error('Chat streaming failed', [
                    'conversation_id' => $conversation->id,
                    'team_id' => $conversation->team_id,
                    'model' => $conversation->model,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                $this->streamEvent([
                    'type' => 'error',
                    'data' => 'An error occurred while processing your request.',
                ]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function authorizeAccess(Request $request, Conversation $conversation): void
    {
        if ($conversation->user_id !== $request->user()->id) {
            abort(403, 'You do not have access to this conversation');
        }
    }

    private function streamEvent(array $payload): void
    {
        echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";

        if (ob_get_level() > 0) {
            @ob_flush();
        }

        flush();
    }
}
