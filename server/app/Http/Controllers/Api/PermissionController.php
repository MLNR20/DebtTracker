<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePermissionRequest;
use App\Http\Requests\UpdatePermissionRequest;
use App\Models\Permission;
use App\Repositories\Contracts\PermissionRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PermissionController extends Controller
{
    public function __construct(protected PermissionRepositoryInterface $permissions)
    {
    }

    /**
     * Paginated by default; `?all=1` returns every permission (used by the
     * role form).
     */
    public function index(Request $request): JsonResponse
    {
        if ($request->boolean('all')) {
            return response()->json($this->permissions->all());
        }

        $perPage = (int) $request->integer('per_page', 15);
        $search = $request->string('search')->value() ?: null;

        return response()->json($this->permissions->paginate($perPage, $search));
    }

    public function store(StorePermissionRequest $request): JsonResponse
    {
        $permission = $this->permissions->create($request->validated());

        return response()->json($permission->refresh(), 201);
    }

    public function show(Permission $permission): JsonResponse
    {
        return response()->json($permission);
    }

    public function update(UpdatePermissionRequest $request, Permission $permission): JsonResponse
    {
        $data = $request->validated();

        if ($permission->is_built_in
            && array_key_exists('permission_key', $data)
            && $data['permission_key'] !== $permission->permission_key) {
            throw ValidationException::withMessages([
                'permission_key' => ['The key of a built-in permission cannot be changed.'],
            ]);
        }

        return response()->json($this->permissions->update($permission->permission_id, $data));
    }

    public function destroy(Permission $permission): JsonResponse
    {
        if ($permission->is_built_in) {
            return response()->json(['message' => 'Built-in permissions cannot be deleted.'], 422);
        }

        $this->permissions->delete($permission->permission_id);

        return response()->json(null, 204);
    }
}
