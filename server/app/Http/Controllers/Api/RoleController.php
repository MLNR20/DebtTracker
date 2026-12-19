<?php

namespace App\Http\Controllers\Api;

use App\Events\RoleAccessChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\SyncRolePagesRequest;
use App\Http\Requests\SyncRolePermissionsRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    private const RELATIONS = ['pages', 'pagePermissions'];

    public function __construct(protected RoleRepositoryInterface $roles)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 15);
        $search = $request->string('search')->value() ?: null;

        return response()->json($this->roles->paginate($perPage, $search, self::RELATIONS));
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $pageIds = $data['page_ids'] ?? [];
        $pagePermissions = $data['page_permissions'] ?? [];
        unset($data['page_ids'], $data['page_permissions']);

        $this->assertPagesAssigned($pagePermissions, $pageIds);

        $role = DB::transaction(function () use ($data, $pageIds, $pagePermissions) {
            $role = $this->roles->create($data);
            $role->pages()->sync($pageIds);
            $role->syncPagePermissions($pagePermissions);

            return $role;
        });

        return response()->json($role->refresh()->load(self::RELATIONS), 201);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json($role->load(self::RELATIONS));
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $data = $request->validated();
        $pageIds = $data['page_ids'] ?? null;
        $pagePermissions = $data['page_permissions'] ?? null;
        unset($data['page_ids'], $data['page_permissions']);

        if ($role->is_admin && array_key_exists('is_admin', $data) && ! $data['is_admin']
            && Role::where('is_admin', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'is_admin' => ['At least one admin role must remain.'],
            ]);
        }

        if ($pagePermissions !== null) {
            $this->assertPagesAssigned($pagePermissions, $pageIds ?? $role->pages()->pluck('pages.page_id')->all());
        }

        $updated = DB::transaction(function () use ($role, $data, $pageIds, $pagePermissions) {
            $updated = $this->roles->update($role->role_id, $data);

            if ($pageIds !== null) {
                $this->syncAssignedPages($updated, $pageIds);
            }

            if ($pagePermissions !== null) {
                $this->syncGrants($updated, $pagePermissions);
            }

            return $updated;
        });

        return response()->json($updated->load(self::RELATIONS));
    }

    public function destroy(Role $role): JsonResponse
    {
        if ($role->is_admin) {
            return response()->json(['message' => 'Admin roles cannot be deleted.'], 422);
        }

        if ($role->users()->exists()) {
            return response()->json(['message' => 'This role is assigned to users. Reassign them before deleting it.'], 409);
        }

        $this->roles->delete($role->role_id);

        return response()->json(null, 204);
    }

    public function pages(Role $role): JsonResponse
    {
        return response()->json($role->pages()->orderBy('pages.sort_order')->get());
    }

    public function syncPages(SyncRolePagesRequest $request, Role $role): JsonResponse
    {
        $this->syncAssignedPages($role, $request->validated()['page_ids']);

        return $this->pages($role);
    }

    public function permissions(Role $role): JsonResponse
    {
        return response()->json($role->grantedPermissions());
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, Role $role): JsonResponse
    {
        $pagePermissions = $request->validated()['page_permissions'];

        $this->assertPagesAssigned($pagePermissions, $role->pages()->pluck('pages.page_id')->all());

        DB::transaction(fn () => $this->syncGrants($role, $pagePermissions));

        return $this->permissions($role);
    }

    /**
     * @param  array<int, string>  $pageIds
     */
    private function syncAssignedPages(Role $role, array $pageIds): void
    {
        $changes = $role->pages()->sync($pageIds);

        if ($changes['attached'] !== [] || $changes['detached'] !== []) {
            event(new RoleAccessChanged($role, RoleAccessChanged::PAGES));
        }
    }

    /**
     * @param  array<int, array{page_id: string, permission_ids: array<int, string>}>  $pagePermissions
     */
    private function syncGrants(Role $role, array $pagePermissions): void
    {
        if ($role->syncPagePermissions($pagePermissions)) {
            event(new RoleAccessChanged($role, RoleAccessChanged::PERMISSIONS));
        }
    }

    /**
     * Permissions only make sense on pages the role has been assigned.
     *
     * @param  array<int, array{page_id: string}>  $pagePermissions
     * @param  array<int, string>  $pageIds
     */
    private function assertPagesAssigned(array $pagePermissions, array $pageIds): void
    {
        if (array_diff(array_column($pagePermissions, 'page_id'), $pageIds) !== []) {
            throw ValidationException::withMessages([
                'page_permissions' => ['Permissions can only be set on pages assigned to the role.'],
            ]);
        }
    }
}
