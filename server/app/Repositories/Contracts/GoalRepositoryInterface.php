<?php

namespace App\Repositories\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;

interface GoalRepositoryInterface extends RepositoryInterface
{
    /**
     * Like paginate(), limited to the goals owned by one user, newest first.
     */
    public function paginateForUser(string $userId, int $perPage = 15, ?string $search = null): LengthAwarePaginator;
}
