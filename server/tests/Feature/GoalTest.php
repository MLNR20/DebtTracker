<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GoalTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(?string $roleName = Role::DEFAULT_USER_NAME): User
    {
        static $n = 0;
        $n++;

        return User::create([
            'role_id' => Role::where('role_name', $roleName)->value('role_id'),
            'first_name' => 'Goal',
            'last_name' => 'Owner',
            'email_address' => "goal{$n}@example.com",
            'user_name' => "goal{$n}",
            'password' => Hash::make('password'),
        ]);
    }

    private function actingAsUser(?User $user = null): User
    {
        $user ??= $this->makeUser();
        Sanctum::actingAs($user, ['access-api']);

        return $user;
    }

    private function makeGoal(User $owner, array $attributes = []): Goal
    {
        return Goal::create($attributes + [
            'user_id' => $owner->user_id,
            'name' => 'Emergency fund',
            'target_amount' => 1000,
        ]);
    }

    public function test_a_goal_is_created_for_the_authenticated_user_with_defaults(): void
    {
        $user = $this->actingAsUser();
        $other = $this->makeUser();

        $this->postJson('/api/goals', [
            'user_id' => $other->user_id,
            'name' => 'Emergency fund',
            'target_amount' => 5000,
            'target_date' => '2027-06-30',
        ])
            ->assertCreated()
            ->assertJson([
                'user_id' => $user->user_id,
                'target_amount' => '5000.00',
                'current_amount' => '0.00',
                'target_date' => '2027-06-30',
                'status' => 'active',
            ]);

        $this->assertDatabaseHas('logs', ['user_id' => $user->user_id, 'logs_type' => 'goal_created']);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAsUser();

        $this->postJson('/api/goals', [
            'target_amount' => 0,
            'current_amount' => -1,
            'target_date' => 'next week',
            'status' => 'unknown',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'target_amount', 'current_amount', 'target_date', 'status']);
    }

    public function test_the_list_holds_only_own_non_deleted_goals_and_can_be_searched(): void
    {
        $user = $this->actingAsUser();
        $this->makeGoal($user);
        $this->makeGoal($user, ['name' => 'New laptop']);
        $this->makeGoal($user, ['name' => 'Removed', 'is_deleted' => true]);
        $this->makeGoal($this->makeUser(), ['name' => 'Someone else laptop']);

        $this->getJson('/api/goals')->assertOk()->assertJsonCount(2, 'data');

        $this->getJson('/api/goals?search=laptop')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'New laptop');
    }

    public function test_a_partial_update_keeps_the_other_fields(): void
    {
        $user = $this->actingAsUser();
        $goal = $this->makeGoal($user, ['description' => 'Rainy days', 'target_date' => '2027-01-15']);

        $this->putJson("/api/goals/{$goal->goal_id}", ['current_amount' => 250.5, 'status' => 'completed'])
            ->assertOk()
            ->assertJson([
                'name' => 'Emergency fund',
                'description' => 'Rainy days',
                'target_date' => '2027-01-15',
                'current_amount' => '250.50',
                'status' => 'completed',
            ]);
    }

    public function test_delete_is_soft_and_hides_the_goal(): void
    {
        $user = $this->actingAsUser();
        $goal = $this->makeGoal($user);

        $this->deleteJson("/api/goals/{$goal->goal_id}")->assertNoContent();

        $this->assertTrue($goal->fresh()->is_deleted);
        $this->getJson("/api/goals/{$goal->goal_id}")->assertNotFound();
    }

    public function test_another_users_goal_cannot_be_read_changed_or_deleted_even_by_an_admin(): void
    {
        $goal = $this->makeGoal($this->makeUser());

        foreach ([Role::DEFAULT_USER_NAME, Role::ADMIN_NAME] as $roleName) {
            $this->actingAsUser($this->makeUser($roleName));

            $this->getJson("/api/goals/{$goal->goal_id}")->assertNotFound();
            $this->putJson("/api/goals/{$goal->goal_id}", ['name' => 'Taken over'])->assertNotFound();
            $this->deleteJson("/api/goals/{$goal->goal_id}")->assertNotFound();
        }

        $this->assertSame('Emergency fund', $goal->fresh()->name);
        $this->assertFalse($goal->fresh()->is_deleted);
    }

    public function test_a_user_without_the_goals_page_is_forbidden(): void
    {
        $this->actingAsUser($this->makeUser(null));

        $this->getJson('/api/goals')->assertForbidden();
    }
}
