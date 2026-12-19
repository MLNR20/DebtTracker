<?php

use App\Models\Page;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->uuid('permission_id')->primary();
            $table->string('permission_key')->unique();
            $table->string('permission_name');
            $table->string('description')->nullable();
            $table->timestamp('date_created')->useCurrent();
            $table->timestamp('date_updated')->useCurrent()->useCurrentOnUpdate();
        });

        // Which actions a role may perform on each page it is assigned.
        Schema::create('role_page_permissions', function (Blueprint $table) {
            $table->uuid('role_id');
            $table->uuid('page_id');
            $table->foreignUuid('permission_id')->constrained('permissions', 'permission_id')->cascadeOnDelete();
            $table->primary(['role_id', 'page_id', 'permission_id']);

            // Unassigning a page from a role removes its permissions with it.
            $table->foreign(['role_id', 'page_id'])
                ->references(['role_id', 'page_id'])
                ->on('role_pages')
                ->cascadeOnDelete();
        });

        RbacSeeder::seedPermissions();
        $this->backfillAssignedPages();
        $this->registerPage();
    }

    public function down()
    {
        Page::where('page_key', 'permissions')->delete();

        Schema::dropIfExists('role_page_permissions');
        Schema::dropIfExists('permissions');
    }

    /**
     * Until now an assigned page allowed every action, so existing assignments
     * keep all the built-in permissions and nobody loses access.
     */
    private function backfillAssignedPages(): void
    {
        $permissionIds = DB::table('permissions')->pluck('permission_id');

        foreach (DB::table('role_pages')->get(['role_id', 'page_id']) as $assignment) {
            DB::table('role_page_permissions')->insert($permissionIds->map(fn (string $permissionId) => [
                'role_id' => $assignment->role_id,
                'page_id' => $assignment->page_id,
                'permission_id' => $permissionId,
            ])->all());
        }
    }

    /**
     * Add the Permissions page to existing installs. Only admin roles get it.
     */
    private function registerPage(): void
    {
        $pagesOrder = Page::where('page_key', 'pages')->value('sort_order');

        Page::firstOrCreate(
            ['page_key' => 'permissions'],
            [
                'page_name' => 'Permissions',
                'page_path' => '/permissions',
                'page_group' => 'Access',
                'sort_order' => ($pagesOrder ?? 0) + 5,
            ],
        );
    }
};
