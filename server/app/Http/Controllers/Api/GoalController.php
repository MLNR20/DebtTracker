<?php

namespace App\Http\Controllers\Api;

use App\DTOs\GoalData;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGoalRequest;
use App\Http\Requests\UpdateGoalRequest;
use App\Models\Goal;
use App\Repositories\Contracts\GoalRepositoryInterface;
use App\Traits\LogsActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Goals are personal: every action is limited to the authenticated user's own
 * goals, and another user's goal responds 404 as if it did not exist.
 */
class GoalController extends Controller
{
    use LogsActivity;

    public function __construct(protected GoalRepositoryInterface $goals)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 15);
        $search = $request->string('search')->value() ?: null;

        $page = $this->goals->paginateForUser($request->user()->getKey(), $perPage, $search);
        $page->through(fn (Goal $goal) => GoalData::fromModel($goal)->toArray());

        return response()->json($page);
    }

    public function store(StoreGoalRequest $request): JsonResponse
    {
        $dto = GoalData::fromRequest($request);

        $goal = $this->goals->create($dto->toPersistable());

        $this->logActivity('goal_created', "Created goal {$goal->name}");

        return response()->json(GoalData::fromModel($goal->refresh())->toArray(), 201);
    }

    public function show(Request $request, Goal $goal): JsonResponse
    {
        $this->abortUnlessOwned($request, $goal);

        return response()->json(GoalData::fromModel($goal)->toArray());
    }

    public function update(UpdateGoalRequest $request, Goal $goal): JsonResponse
    {
        $this->abortUnlessOwned($request, $goal);

        $dto = GoalData::fromRequest($request);

        $updated = $this->goals->update(
            $goal->goal_id,
            $dto->toPersistable(array_keys($request->validated())),
        );

        $this->logActivity('goal_updated', "Updated goal {$updated->name}");

        return response()->json(GoalData::fromModel($updated)->toArray());
    }

    public function destroy(Request $request, Goal $goal): JsonResponse
    {
        $this->abortUnlessOwned($request, $goal);

        $this->logActivity('goal_deleted', "Deleted goal {$goal->name}");

        $this->goals->softDelete($goal->goal_id);

        return response()->json(null, 204);
    }

    private function abortUnlessOwned(Request $request, Goal $goal): void
    {
        abort_if($goal->is_deleted || $goal->user_id !== $request->user()->getKey(), 404);
    }
}
