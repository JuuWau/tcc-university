<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserUniversityScopeTest extends TestCase
{
    use RefreshDatabase;

    private University $mine;

    private University $other;

    protected function setUp(): void
    {
        parent::setUp();

        Role::unguarded(function () {
            foreach ([
                Role::ADMIN => ['Admin', 'admin'],
                Role::STUDENT => ['Student', 'student'],
                Role::RECEPTIONIST => ['Recepção', 'recepcionist'],
                Role::PROFESSOR => ['Professor', 'professor'],
            ] as $id => [$name, $slug]) {
                Role::query()->create([
                    'id' => $id,
                    'name' => $name,
                    'slug' => $slug,
                    'guard_name' => 'web',
                ]);
            }
        });

        foreach (['users.view', 'users.personal-page.view', 'users.personal-page.updatePersonalData', 'users.deactivate', 'users.delete'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findById(Role::ADMIN)->givePermissionTo(Permission::all());
        Role::findById(Role::PROFESSOR)->givePermissionTo(['users.personal-page.view', 'users.personal-page.updatePersonalData']);

        $this->mine = University::factory()->create();
        $this->other = University::factory()->create();
    }

    public function test_users_table_status_and_filters_follow_email_verification_and_deactivation(): void
    {
        $admin = $this->makeUser($this->mine, Role::ADMIN);
        $active = $this->makeUser($this->mine, Role::PROFESSOR);
        $pending = $this->makeUser($this->mine, Role::RECEPTIONIST);
        $pending->markEmailAsUnverified();
        $inactive = $this->makeUser($this->mine, Role::RECEPTIONIST);
        $inactive->delete();

        $this->actingAs($admin);
        $this->getJson(route('users.table', ['status' => 'active', 'sort_field' => 'email']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $active->id, 'status' => 'active', 'invite' => null]);
        $this->getJson(route('users.table', ['status' => 'pending']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.0.status', 'pending');
        $this->getJson(route('users.table', ['status' => 'inactive']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $inactive->id)
            ->assertJsonPath('data.0.status', 'inactive');
    }

    public function test_admin_can_deactivate_user_of_own_university(): void
    {
        $target = $this->makeUser($this->mine, Role::RECEPTIONIST);

        $this->actingAs($this->makeUser($this->mine, Role::ADMIN))
            ->deleteJson(route('users.deactivate', $target->id))
            ->assertOk();

        $this->assertSoftDeleted($target);
    }

    public function test_admin_cannot_deactivate_or_delete_user_of_another_university(): void
    {
        $admin = $this->makeUser($this->mine, Role::ADMIN);
        $target = $this->makeUser($this->other, Role::RECEPTIONIST);

        $this->actingAs($admin)
            ->deleteJson(route('users.deactivate', $target->id))
            ->assertNotFound();

        $this->actingAs($admin)
            ->deleteJson(route('users.destroy', $target->id))
            ->assertNotFound();

        $this->assertNotSoftDeleted($target);
    }

    public function test_admin_cannot_view_user_of_another_university(): void
    {
        $this->actingAs($this->makeUser($this->mine, Role::ADMIN))
            ->getJson(route('users.show', $this->makeUser($this->other, Role::RECEPTIONIST)->id))
            ->assertForbidden();
    }

    public function test_admin_cannot_update_user_of_another_university(): void
    {
        $this->actingAs($this->makeUser($this->mine, Role::ADMIN))
            ->patchJson(route('users.update', $this->makeUser($this->other, Role::RECEPTIONIST)->id), [])
            ->assertNotFound();
    }

    public function test_professor_cannot_update_another_user_of_same_university(): void
    {
        $admin = $this->makeUser($this->mine, Role::ADMIN);

        $this->actingAs($this->makeUser($this->mine, Role::PROFESSOR))
            ->patchJson(route('users.update', $admin->id), ['email' => 'hacker@example.com', 'password' => 'novasenha123'])
            ->assertForbidden();

        $this->assertNotSame('hacker@example.com', $admin->fresh()->email);
    }

    private function makeUser(University $university, int $roleId): User
    {
        $user = User::factory()->create(['university_id' => $university->id]);

        $user->assignRole($roleId);

        return $user;
    }
}
