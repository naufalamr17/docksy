<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FolderController extends Controller
{
    /**
     * List folders for the user's team.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Folder::where('team_id', $request->user()->team_id)
            ->with(['creator:id,name', 'children:id,name,parent_id']);

        // Get root-level folders only if no parent specified
        if ($request->has('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        } else {
            $query->whereNull('parent_id');
        }

        $folders = $query->withCount('documents')
            ->orderBy('name')
            ->get();

        return response()->json(['folders' => $folders]);
    }

    /**
     * Create a new folder.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|uuid|exists:folders,id',
        ]);

        $folder = Folder::create([
            'name' => $validated['name'],
            'team_id' => $request->user()->team_id,
            'parent_id' => $validated['parent_id'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return response()->json(['folder' => $folder->load('creator:id,name')], 201);
    }

    /**
     * Update a folder.
     */
    public function update(Request $request, Folder $folder): JsonResponse
    {
        if ($folder->team_id !== $request->user()->team_id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $folder->update($validated);

        return response()->json(['folder' => $folder]);
    }

    /**
     * Delete a folder (documents inside will have folder_id set to null).
     */
    public function destroy(Request $request, Folder $folder): JsonResponse
    {
        if ($folder->team_id !== $request->user()->team_id) {
            abort(403);
        }

        $folder->delete();

        return response()->json(['message' => 'Folder deleted successfully']);
    }
}
