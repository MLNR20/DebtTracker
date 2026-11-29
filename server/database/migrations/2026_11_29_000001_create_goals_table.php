<?php

use App\Models\Page;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('goals', function (Blueprint $table) {
            $table->uuid('goal_id')->primary();
            $table->foreignUuid('user_id')->constrained('users', 'user_id');
            $table->string('name');
            $table->string('description')->nullable();
            $table->decimal('target_amount', 12, 2);
            $table->decimal('current_amount', 12, 2)->default(0);
            $table->date('target_date')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_deleted')->default(false);
            $table->timestamp('date_created')->useCurrent();
            $table->timestamp('date_updated')->useCurrent()->useCurrentOnUpdate();
        });

        $this->registerPage();
    }

    public function down()
    {
        Page::where('page_key', 'goals')->delete();

        Schema::dropIfExists('goals');
    }

    /**
     * Add the Goals page to existing installs and grant it to the default User
     * role. Only this page is touched, so admin edits to other pages survive.
     */
    private function registerPage(): void
    {
        $achievementsOrder = Page::where('page_key', 'achievements')->value('sort_order');

        $page = Page::firstOrCreate(
            ['page_key' => 'goals'],
            [
                'page_name' => 'Goals',
                'page_path' => '/goals',
                'page_group' => 'Activity',
                'sort_order' => ($achievementsOrder ?? 0) + 5,
            ],
        );

        Role::where('role_name', Role::DEFAULT_USER_NAME)
            ->first()
            ?->pages()
            ->syncWithoutDetaching([$page->page_id]);
    }
};
