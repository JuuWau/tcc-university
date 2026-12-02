<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Permission;
use App\Models\PrePatient;
use App\Models\Specialty;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClinicUniversityScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Clinic $otherClinic;

    protected function setUp(): void
    {
        parent::setUp();

        $mine = University::factory()->create();
        $other = University::factory()->create();

        $this->user = User::factory()->create([
            'university_id' => $mine->id,
            'password' => Hash::make('password'),
        ]);

        foreach (['clinics.create', 'clinics.update', 'clinics.activate', 'clinics.deactivate', 'clinics.delete'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $this->user->givePermissionTo(Permission::all());

        $this->otherClinic = Clinic::query()->create([
            'university_id' => $other->id,
            'name' => 'Clínica de outra universidade',
            'active' => true,
        ]);
    }

    public function test_store_assigns_the_authenticated_user_university(): void
    {
        $this->actingAs($this->user);

        $specialty = Specialty::query()->create(['name' => 'Ortodontia']);

        $this->postJson(route('clinics.store'), [
            'name' => 'Nova clínica',
            'specialty_ids' => [$specialty->id],
        ])->assertOk();

        $this->assertDatabaseHas('clinics', [
            'name' => 'Nova clínica',
            'university_id' => $this->user->university_id,
        ]);
    }

    public function test_clinics_of_another_university_are_not_found(): void
    {
        $this->actingAs($this->user);

        $this->putJson(route('clinics.update', $this->otherClinic), ['name' => 'X'])->assertNotFound();
        $this->patchJson(route('clinics.deactivate', $this->otherClinic))->assertNotFound();
        $this->patchJson(route('clinics.activate', $this->otherClinic))->assertNotFound();
        $this->deleteJson(route('clinics.destroy', $this->otherClinic))->assertNotFound();

        $this->getJson(route('clinics.getClinics'))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_clinic_tables_only_list_pre_patients_of_the_selected_clinic(): void
    {
        $this->user->givePermissionTo(Permission::findOrCreate('clinics-management.view', 'web'));
        $this->actingAs($this->user);

        $clinic = Clinic::create(['name' => 'Clínica selecionada', 'active' => true]);
        $otherClinic = Clinic::create(['name' => 'Outra clínica da mesma universidade', 'active' => true]);

        foreach (['waiting' => 'waitingList', 'enrolled' => 'prePatientClinics'] as $status => $relation) {
            $prePatients = [];

            foreach ([$clinic, $otherClinic] as $recordClinic) {
                $prePatient = PrePatient::create([
                    'name' => "Pré-paciente {$recordClinic->id} {$status}",
                    'biological_sex' => 'female',
                    'patient_type' => 'adult',
                ]);
                $recordClinic->{$relation}()->create([
                    'pre_patient_id' => $prePatient->id,
                    'enrolled_at' => now(),
                ]);
                $prePatients[$recordClinic->id] = $prePatient;
            }

            $this->getJson(route('clinics-management.table', ['clinic' => $clinic, 'status' => $status]))
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.pre_patient_id', $prePatients[$clinic->id]->id)
                ->assertJsonPath('data.0.status', $status)
                ->assertJsonPath('meta.total', 1);
        }
    }
}
