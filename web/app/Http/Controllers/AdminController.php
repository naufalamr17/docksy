<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * List all users in the team.
     */
    public function users(Request $request): JsonResponse
    {
        $users = User::where('team_id', $request->user()->team_id)
            ->withCount('documents')
            ->orderBy('name')
            ->paginate($request->get('per_page', 20));

        return response()->json($users);
    }

    /**
     * Invite/create a new user for the team.
     */
    public function createUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|string|in:admin,manager,member',
        ]);

        $user = User::create([
            ...$validated,
            'team_id' => $request->user()->team_id,
        ]);

        AuditLog::log('admin.user.create', 'user', $user->id, [
            'role' => $validated['role'],
        ]);

        return response()->json(['user' => $user], 201);
    }

    /**
     * Update a user's role.
     */
    public function updateUser(Request $request, User $user): JsonResponse
    {
        if ($user->team_id !== $request->user()->team_id) {
            abort(403);
        }

        $validated = $request->validate([
            'role' => 'sometimes|string|in:admin,manager,member',
            'name' => 'sometimes|string|max:255',
        ]);

        $user->update($validated);

        AuditLog::log('admin.user.update', 'user', $user->id, $validated);

        return response()->json(['user' => $user]);
    }

    /**
     * Delete a user.
     */
    public function deleteUser(Request $request, User $user): JsonResponse
    {
        if ($user->team_id !== $request->user()->team_id) {
            abort(403);
        }

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Cannot delete yourself'], 422);
        }

        AuditLog::log('admin.user.delete', 'user', $user->id);

        $user->delete();

        return response()->json(['message' => 'User deleted']);
    }

    /**
     * Get audit logs.
     */
    public function auditLogs(Request $request): JsonResponse
    {
        $query = AuditLog::with('user:id,name,email')
            ->orderBy('created_at', 'desc');

        if ($request->has('action')) {
            $query->where('action', 'like', $request->action . '%');
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $logs = $query->paginate($request->get('per_page', 50));

        return response()->json($logs);
    }

    /**
     * Dashboard stats.
     */
    public function stats(Request $request): JsonResponse
    {
        $teamId = $request->user()->team_id;

        return response()->json([
            'total_documents' => Document::where('team_id', $teamId)->count(),
            'ready_documents' => Document::where('team_id', $teamId)->where('status', 'ready')->count(),
            'processing_documents' => Document::where('team_id', $teamId)->where('status', 'processing')->count(),
            'failed_documents' => Document::where('team_id', $teamId)->where('status', 'failed')->count(),
            'total_users' => User::where('team_id', $teamId)->count(),
            'total_storage_bytes' => Document::where('team_id', $teamId)->sum('size_bytes'),
        ]);
    }
}
