<?php

namespace App\Repositories;

use App\Models\Permission;
use App\Repositories\Contracts\PermissionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class PermissionRepository extends BaseRepository implements PermissionRepositoryInterface
{
    protected array $searchable = ['permission_key', 'permission_name', 'description'];

    public function __construct(Permission $model)
    {
        parent::__construct($model);
    }

    /**
     * Built-in permissions first, in their usual order, then the rest by name.
     */
    public function all(): Collection
    {
        return $this->newQuery()->orderBy('permission_name')->get()
            ->sortBy(function (Permission $permission) {
                $position = array_search($permission->permission_key, Permission::BUILT_IN, true);

                return $position === false ? count(Permission::BUILT_IN) : $position;
            })
            ->values();
    }
}
