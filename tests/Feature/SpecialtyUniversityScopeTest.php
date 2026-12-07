<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Specialty;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecialtyUniversityScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialty_name_is_unique_within_the_authenticated_user_university(): void
    {
        $university = University::factory()->create();
        $otherUniversity = University::factory()->create();
        $user = User::factory()->create(['university_id' => $university->id]);
        $user->givePermissionTo(Permission::findOrCreate('specialties.create', 'web'));

        $name = 'Ortodontia';
        Specialty::query()->create([
            'university_id' => $otherUniversity->id,
            'name' => $name,
        ]);

        $this->actingAs($user)
            ->postJson(route('specialties.store'), ['name' => $name])
            ->assertOk();

        $this->assertDatabaseHas('specialties', [
            'university_id' => $university->id,
            'name' => $name,
        ]);

        $this->postJson(route('specialties.store'), ['name' => $name])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }
}
