<?php

namespace Tests\Feature;

use App\Models\Log;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePagePermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(Role $role): User
    {
        static $n = 0;
        $n++;

        $user = User::create([
            'role_id' => $role->role_id,
            'first_name' => 'Rbac',
            'last_name' => 'Tester',
            'email_address' => "rbac{$n}@example.com",
            'user_name' => "rbac{$n}",
            'password' => Hash::make('password'),
        ]);

        Sanctum::actingAs($user, ['access-api']);

        return $user;
    }

    private function actingAsAdmin(): User
    {
        return $this->actingAsRole(Role::where('role_name', Role::ADMIN_NAME)->firstOrFail());
    }

    private function pageId(string $key): string
    {
        return Page::where('page_key', $key)->value('page_id');
    }

    /**
     * @return array<int, string>
     */
    private function permissionIds(string ...$keys): array
    {
        return Permission::whereIn('permission_key', $keys)->pluck('permission_id')->all();
    }

    /**
     * @param  array<string, array<int, string>>  $grants  page key => permission keys
     */
    private function makeRole(array $grants, string $name = 'Clerk'): Role
    {
        $role = Role::create(['role_name' => $name]);
        $role->pages()->sync(array_map(fn (string $key) => $this->pageId($key), array_keys($grants)));

        foreach ($grants as $pageKey => $permissionKeys) {
            $role->syncPagePermissions([[
                'page_id' => $this->pageId($pageKey),
                'permission_ids' => $this->permissionIds(...$permissionKeys),
            ]]);
        }

        return $role;
    }

    public function test_the_migration_seeds_built_in_permissions_and_keeps_existing_access(): void
    {
        $this->assertEqualsCanonicalizing(Permission::BUILT_IN, Permission::pluck('permission_key')->all());

        $user = Role::where('role_name', Role::DEFAULT_USER_NAME)->firstOrFail();

        $this->assertSame(
            $user->pages()->count() * count(Permission::BUILT_IN),
            $user->pagePermissions()->count(),
        );
    }

    public function test_each_http_action_needs_its_own_permission(): void
    {
        $this->actingAsRole($this->makeRole(['roles' => ['view']]));
        $target = Role::create(['role_name' => 'Target']);

        $this->getJson('/api/roles')->assertOk();
        $this->getJson("/api/roles/{$target->role_id}/permissions")->assertOk();
        $this->postJson('/api/roles', ['role_name' => 'New'])->assertForbidden();
        $this->putJson("/api/roles/{$target->role_id}", ['role_name' => 'Renamed'])->assertForbidden();
        $this->putJson("/api/roles/{$target->role_id}/pages", ['page_ids' => []])->assertForbidden();
        $this->putJson("/api/roles/{$target->role_id}/permissions", ['page_permissions' => []])->assertForbidden();
        $this->deleteJson("/api/roles/{$target->role_id}")->assertForbidden();
    }

    public function test_a_permission_on_one_page_does_not_carry_to_another(): void
    {
        $this->actingAsRole($this->makeRole(['roles' => ['view', 'create'], 'pages' => ['view']]));

        $this->postJson('/api/roles', ['role_name' => 'New'])->assertCreated();
        $this->postJson('/api/pages', [
            'page_key' => 'reports',
            'page_name' => 'Reports',
            'page_path' => '/reports',
        ])->assertForbidden();
    }

    public function test_me_lists_only_viewable_pages_with_their_permissions(): void
    {
        $this->actingAsRole($this->makeRole(['roles' => ['view', 'update'], 'pages' => ['create']]));

        $pages = $this->getJson('/api/me')->assertOk()->json('pages');

        $this->assertSame(['roles'], array_column($pages, 'page_key'));
        $this->assertEqualsCanonicalizing(['view', 'update'], $pages[0]['permissions']);
    }

    public function test_a_role_is_saved_with_exactly_the_chosen_permissions(): void
    {
        $this->actingAsAdmin();

        $roleId = $this->postJson('/api/roles', [
            'role_name' => 'Auditor',
            'page_ids' => [$this->pageId('logs'), $this->pageId('debts')],
            'page_permissions' => [
                ['page_id' => $this->pageId('logs'), 'permission_ids' => $this->permissionIds('view')],
            ],
        ])->assertCreated()->json('role_id');

        $role = Role::findOrFail($roleId);

        $this->assertSame(1, $role->pagePermissions()->where('page_id', $this->pageId('logs'))->count());
        // A page with no explicit list starts with every built-in permission.
        $this->assertSame(4, $role->pagePermissions()->where('page_id', $this->pageId('debts'))->count());
    }

    public function test_permissions_on_an_unassigned_page_are_rejected_before_anything_is_saved(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/roles', [
            'role_name' => 'Auditor',
            'page_ids' => [],
            'page_permissions' => [
                ['page_id' => $this->pageId('logs'), 'permission_ids' => $this->permissionIds('view')],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('page_permissions');

        $this->assertDatabaseMissing('roles', ['role_name' => 'Auditor']);
    }

    public function test_removing_a_page_role_or_permission_removes_its_grants(): void
    {
        $this->actingAsAdmin();
        $role = $this->makeRole(['logs' => ['view'], 'debts' => ['view']]);
        $export = Permission::create(['permission_key' => 'export', 'permission_name' => 'Export']);
        $role->syncPagePermissions([[
            'page_id' => $this->pageId('debts'),
            'permission_ids' => [...$this->permissionIds('view'), $export->permission_id],
        ]]);

        $this->putJson("/api/roles/{$role->role_id}/pages", ['page_ids' => [$this->pageId('debts')]])->assertOk();
        $this->assertSame(2, $role->pagePermissions()->count());

        $this->deleteJson("/api/permissions/{$export->permission_id}")->assertNoContent();
        $this->assertSame(1, $role->pagePermissions()->count());

        $this->deleteJson("/api/roles/{$role->role_id}")->assertNoContent();
        $this->assertSame(0, RolePagePermission::where('role_id', $role->role_id)->count());
    }

    public function test_permissions_can_be_created_searched_and_updated(): void
    {
        $this->actingAsAdmin();

        $id = $this->postJson('/api/permissions', ['permission_key' => 'export', 'permission_name' => 'Export'])
            ->assertCreated()
            ->assertJson(['is_built_in' => false])
            ->json('permission_id');

        $this->postJson('/api/permissions', ['permission_key' => 'export', 'permission_name' => 'Again'])
            ->assertStatus(422);
        $this->getJson('/api/permissions?search=expo')->assertOk()->assertJsonCount(1, 'data');
        $this->putJson("/api/permissions/{$id}", ['permission_name' => 'Export CSV'])
            ->assertOk()
            ->assertJson(['permission_name' => 'Export CSV', 'permission_key' => 'export']);
        $this->getJson('/api/permissions?all=1')->assertOk()->assertJsonPath('0.permission_key', 'view');
    }

    public function test_built_in_permissions_keep_their_key_and_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        [$viewId] = $this->permissionIds('view');

        $this->putJson("/api/permissions/{$viewId}", ['permission_key' => 'see'])->assertStatus(422);
        $this->deleteJson("/api/permissions/{$viewId}")->assertStatus(422);
        $this->assertDatabaseHas('permissions', ['permission_key' => 'view']);
    }

    public function test_listeners_log_role_page_and_permission_changes(): void
    {
        $this->actingAsAdmin();

        foreach (
            [
                ['roles', ['role_name' => 'Temp'], ['role_name' => 'Temp 2'], 'role_id', 'role'],
                ['pages', ['page_key' => 'temp', 'page_name' => 'Temp', 'page_path' => '/temp'], ['page_name' => 'Temp 2'], 'page_id', 'page'],
                ['permissions', ['permission_key' => 'temp', 'permission_name' => 'Temp'], ['permission_name' => 'Temp 2'], 'permission_id', 'permission'],
            ] as [$uri, $create, $update, $key, $kind]
        ) {
            $id = $this->postJson("/api/{$uri}", $create)->assertCreated()->json($key);
            $this->putJson("/api/{$uri}/{$id}", $update)->assertOk();
            $this->deleteJson("/api/{$uri}/{$id}")->assertNoContent();

            foreach (['created', 'updated', 'deleted'] as $action) {
                $this->assertSame(1, Log::where('logs_type', "{$kind}_{$action}")->count(), "{$kind}_{$action}");
            }

            $this->assertDatabaseHas('logs', ['logs_details' => "Deleted {$kind} Temp 2"]);
        }
    }

    public function test_listeners_log_access_changes_only_when_something_changed(): void
    {
        $this->actingAsAdmin();
        $role = $this->makeRole([]);
        $pages = ['page_ids' => [$this->pageId('logs')]];
        $grants = ['page_permissions' => [
            ['page_id' => $this->pageId('logs'), 'permission_ids' => $this->permissionIds('view')],
        ]];

        foreach (range(1, 2) as $attempt) {
            $this->putJson("/api/roles/{$role->role_id}/pages", $pages)->assertOk();
            $this->putJson("/api/roles/{$role->role_id}/permissions", $grants)->assertOk();
        }

        $this->assertSame(1, Log::where('logs_type', 'role_pages_updated')->count());
        $this->assertSame(1, Log::where('logs_type', 'role_permissions_updated')->count());
    }

    public function test_changes_with_nobody_signed_in_are_not_logged(): void
    {
        Role::create(['role_name' => 'Seeded']);

        $this->assertSame(0, Log::count());
    }
}
