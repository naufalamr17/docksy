<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Document;
use App\Services\AIGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function __construct(
        private AIGatewayService $aiGateway
    ) {}

    /**
     * List documents for the user's team.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Document::forTeam($request->user()->team_id)
            ->with(['uploader:id,name,email', 'folder:id,name']);

        // Filter by folder
        if ($request->has('folder_id')) {
            $query->where('folder_id', $request->folder_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search by name
        if ($request->has('search')) {
            $query->where('original_name', 'ilike', '%' . $request->search . '%');
        }

        $documents = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        return response()->json($documents);
    }

    /**
     * Upload one or more documents.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'files' => 'required|array|min:1|max:10',
            'files.*' => 'required|file|max:51200|mimes:pdf,docx,xlsx,doc,xls',
            'folder_id' => 'nullable|uuid|exists:folders,id',
        ]);

        $user = $request->user();
        $documents = [];

        foreach ($request->file('files') as $file) {
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $storagePath = "documents/{$user->team_id}/{$filename}";

            // Store the file
            Storage::disk('local')->putFileAs(
                "documents/{$user->team_id}",
                $file,
                $filename
            );

            $document = Document::create([
                'filename' => $filename,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'storage_path' => $storagePath,
                'status' => 'pending',
                'folder_id' => $request->folder_id,
                'uploaded_by' => $user->id,
                'team_id' => $user->team_id,
            ]);

            $documents[] = $document;

            AuditLog::log('document.upload', 'document', $document->id, [
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
            ]);

            // Trigger AI service ingestion
            $this->aiGateway->ingestDocument($document);
        }

        return response()->json([
            'message' => count($documents) . ' document(s) uploaded successfully',
            'documents' => $documents,
        ], 201);
    }

    /**
     * Get document details.
     */
    public function show(Request $request, Document $document): JsonResponse
    {
        $this->authorizeTeamAccess($request, $document);

        $document->load(['uploader:id,name,email', 'folder:id,name']);
        $document->append('formatted_size');

        return response()->json(['document' => $document]);
    }

    /**
     * Delete a document.
     */
    public function destroy(Request $request, Document $document): JsonResponse
    {
        $this->authorizeTeamAccess($request, $document);

        // Delete file from storage
        Storage::disk('local')->delete($document->storage_path);

        AuditLog::log('document.delete', 'document', $document->id, [
            'original_name' => $document->original_name,
        ]);

        // Delete chunks via AI service
        $this->aiGateway->deleteDocumentChunks($document->id);

        $document->delete();

        return response()->json(['message' => 'Document deleted successfully']);
    }

    /**
     * Generate a signed download URL for a document.
     */
    public function download(Request $request, Document $document): JsonResponse
    {
        $this->authorizeTeamAccess($request, $document);

        $path = Storage::disk('local')->path($document->storage_path);

        if (!file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        AuditLog::log('document.download', 'document', $document->id);

        // For local storage, return a temporary URL via a signed route
        $url = url("/api/documents/{$document->id}/file?" . http_build_query([
            'token' => encrypt($document->id . '|' . now()->addMinutes(30)->timestamp),
        ]));

        return response()->json(['url' => $url, 'filename' => $document->original_name]);
    }

    /**
     * Serve the actual file (via signed token).
     */
    public function serveFile(Request $request, Document $document)
    {
        try {
            $data = decrypt($request->query('token'));
            [$docId, $expiry] = explode('|', $data);

            if ($docId !== $document->id || now()->timestamp > (int) $expiry) {
                return response()->json(['message' => 'Invalid or expired token'], 403);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Invalid token'], 403);
        }

        $path = Storage::disk('local')->path($document->storage_path);

        return response()->download($path, $document->original_name);
    }

    /**
     * Summarize a document.
     */
    public function summarize(Request $request, Document $document): JsonResponse
    {
        $this->authorizeTeamAccess($request, $document);

        if (!$document->isReady()) {
            return response()->json([
                'message' => 'Document is not ready for summarization',
            ], 422);
        }

        $model = $request->get('model', config('services.ai.default_model', 'gemini'));
        $result = $this->aiGateway->summarizeDocument($document->id, $model);

        AuditLog::log('document.summarize', 'document', $document->id);

        return response()->json($result);
    }

    /**
     * Compare two documents.
     */
    public function compare(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_ids' => 'required|array|min:2|max:2',
            'document_ids.*' => 'required|uuid|exists:documents,id',
        ]);

        $user = $request->user();
        $documents = Document::whereIn('id', $validated['document_ids'])
            ->where('team_id', $user->team_id)
            ->where('status', 'ready')
            ->get();

        if ($documents->count() !== 2) {
            return response()->json([
                'message' => 'Both documents must belong to your team and be ready',
            ], 422);
        }

        $model = $request->get('model', config('services.ai.default_model', 'gemini'));
        $result = $this->aiGateway->compareDocuments(
            $validated['document_ids'][0],
            $validated['document_ids'][1],
            $model
        );

        AuditLog::log('document.compare', 'document', null, [
            'document_ids' => $validated['document_ids'],
        ]);

        return response()->json($result);
    }

    /**
     * Ensure the document belongs to the user's team.
     */
    private function authorizeTeamAccess(Request $request, Document $document): void
    {
        if ($document->team_id !== $request->user()->team_id) {
            abort(403, 'You do not have access to this document');
        }
    }
}
