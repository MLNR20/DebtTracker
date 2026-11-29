<?php

namespace App\Repositories;

use App\Models\Goal;
use App\Repositories\Contracts\GoalRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class GoalRepository extends BaseRepository implements GoalRepositoryInterface
{
    protected array $searchable = ['name', 'description', 'status'];

    public function __construct(Goal $model)
    {
        parent::__construct($model);
    }

    public function paginateForUser(string $userId, int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return $this->listQuery($search)
            ->where('user_id', $userId)
            ->latest('date_created')
            ->paginate($perPage);
    }
}
