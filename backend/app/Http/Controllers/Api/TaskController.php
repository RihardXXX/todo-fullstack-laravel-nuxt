<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListTasksRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskController extends Controller
{
    /**
     * Paginated task list with filtering, search and sorting.
     * Admins see every task; regular users only their own.
     */
    public function index(ListTasksRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $user = $request->user();

        $query = Task::query()->with('user');

        if (! $user->isAdmin()) {
            $query->whereBelongsTo($user);
        }

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $query->search($validated['search'] ?? null);

        $sort = $validated['sort'] ?? 'created_at';
        $direction = $validated['direction'] ?? 'desc';

        $query->orderBy($sort, $direction);

        // Stable tiebreaker: without it, pagination can drop or duplicate rows
        // when the primary sort column has ties (e.g. a batch of seeded tasks
        // sharing the same created_at second).
        if ($sort !== 'id') {
            $query->orderBy('id', $direction);
        }

        $perPage = (int) ($validated['per_page'] ?? 10);

        return TaskResource::collection(
            $query->paginate($perPage)->withQueryString()
        );
    }

    /**
     * Create a task owned by the authenticated user.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $request->user()->tasks()->create($request->validated());
        // Owner is already loaded on the request — avoid a redundant query.
        $task->setRelation('user', $request->user());

        return TaskResource::make($task)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single task (owner or admin only).
     */
    public function show(Task $task): TaskResource
    {
        $this->authorize('view', $task);

        return TaskResource::make($task->load('user'));
    }

    /**
     * Update a task (owner or admin only).
     */
    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $this->authorize('update', $task);

        $task->update($request->validated());

        return TaskResource::make($task->load('user'));
    }

    /**
     * Delete a task (owner or admin only).
     */
    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->json(null, 204);
    }
}
