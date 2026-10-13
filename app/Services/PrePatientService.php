<?php

namespace App\Services;

use App\Constants\ActivityModules;
use App\Data\PrePatients\PrePatientTableFiltersData;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PrePatient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PrePatientService
{
        public function paginate(PrePatientTableFiltersData $filters)
        {
                $query = $this->baseQuery($filters);

                $this->applyFilters($query, $filters);

                return $query
                        ->orderBy(
                                $this->resolveSortField($filters->sortField),
                                $filters->sortDir
                        )
                        ->paginate(
                                $filters->perPage,
                                ['pre_patients.*'],
                                'page',
                                $filters->page
                        );
        }

        private function baseQuery(PrePatientTableFiltersData $filters): Builder
        {
                return PrePatient::query()
                        ->where('university_id', $filters->universityId)
                        ->with([
                                'waitingLists.clinic',
                        ]);
        }

        private function applyFilters(Builder $query, PrePatientTableFiltersData $filters): void
        {
                $query
                        ->when(
                                $filters->search,
                                function (Builder $query, string $search) {
                                        $query->where(function (Builder $query) use ($search) {
                                                $query->where('name', 'ilike', "%{$search}%")
                                                        ->orWhere('cpf', 'ilike', "%{$search}%");
                                        });
                                }
                        )
                        ->when(
                                $filters->status,
                                fn(Builder $query, string $status) =>
                                $query->where('status', $status)
                        )
                        ->when(
                                $filters->clinicId,
                                fn(Builder $query, int $clinicId) =>
                                $query->whereHas(
                                        'waitingLists',
                                        fn(Builder $query) =>
                                        $query->where('clinic_id', $clinicId)
                                )
                        );
        }

        private function resolveSortField(string $sortField): string
        {
                return match ($sortField) {
                        'name' => 'name',
                        'status' => 'status',
                        'created_at' => 'created_at',
                        default => 'created_at',
                };
        }

        public function create(array $data): PrePatient
        {
                $prePatient = PrePatient::create([
                        'university_id' => auth()->user()->university_id,
                        'name' => $data['name'],
                        'cpf' => $data['cpf'] ?? null,
                        'birth_date' => $data['birth_date'] ?? null,
                        'biological_sex' => $data['biological_sex'],
                        'phone' => $data['phone'] ?? null,
                        'email' => $data['email'] ?? null,
                        'patient_type' => $data['patient_type'],
                        'status' => PrePatient::STATUS_WAITING,
                ]);

                ActivityLogService::created(
                        ActivityModules::PRE_PATIENTS,
                        "Cadastrou o pré-paciente '{$prePatient->name}'.",
                        $prePatient,
                        ActivityLogService::getCreatedChanges($prePatient),
                );

                return $prePatient;
        }

        public function update(PrePatient $prePatient, array $data,): PrePatient
        {
                $prePatient->fill([
                        'name' => $data['name'],
                        'cpf' => $data['cpf'] ?? null,
                        'birth_date' => $data['birth_date'] ?? null,
                        'biological_sex' => $data['biological_sex'],
                        'phone' => $data['phone'] ?? null,
                        'email' => $data['email'] ?? null,
                        'patient_type' => $data['patient_type'],
                ]);

                $changes = ActivityLogService::getChanges($prePatient);

                if (! empty($changes)) {
                        $prePatient->save();

                        ActivityLogService::updated(
                                ActivityModules::PRE_PATIENTS,
                                "Atualizou o pré-paciente '{$prePatient->name}'.",
                                $prePatient,
                                $changes,
                        );
                }

                return $prePatient->fresh();
        }

        public function delete(PrePatient $prePatient): void
        {
                if ($prePatient->waitingLists()->exists()) {
                        throw new \RuntimeException('Não é possível excluir o pré-paciente, pois ele possui vínculo com uma ou mais clínicas.',);
                }

                ActivityLogService::deleted(
                        ActivityModules::PRE_PATIENTS,
                        "Excluiu o pré-paciente '{$prePatient->name}'.",
                        $prePatient,
                        ActivityLogService::getCreatedChanges($prePatient),
                );

                $prePatient->delete();
        }

        public function convert(PrePatient $prePatient, string $code): Patient
        {
                return DB::transaction(function () use ($prePatient, $code) {
                        if ($prePatient->status !== PrePatient::STATUS_WAITING) {
                                throw new \RuntimeException(
                                        'Este pré-paciente não pode mais ser convertido.',
                                );
                        }

                        $patient = Patient::create([
                                'university_id' => $prePatient->university_id,
                                'pre_patient_id' => $prePatient->id,
                                'code' => $code,
                                'name' => $prePatient->name,
                                'cpf' => $prePatient->cpf,
                                'birth_date' => $prePatient->birth_date,
                                'biological_sex' => $prePatient->biological_sex,
                                'phone' => $prePatient->phone,
                                'email' => $prePatient->email,
                                'patient_type' => $prePatient->patient_type,
                        ]);

                        $enrollments = $prePatient->prePatientClinics()->with('clinic')->get();
                        $waitingLists = $prePatient->waitingLists()->with('clinic')->get();

                        foreach ($enrollments as $enrollment) {
                                ActivityLogService::deleted(
                                        ActivityModules::PRE_PATIENTS,
                                        "Removeu a inscrição do pré-paciente '{$prePatient->name}' na clínica '{$enrollment->clinic?->name}' ao convertê-lo em paciente.",
                                        $prePatient,
                                        [
                                                'clinic' => [
                                                        'old' => [$enrollment->clinic?->name],
                                                        'new' => [],
                                                ],
                                        ],
                                );
                        }

                        foreach ($waitingLists as $waitingList) {
                                ActivityLogService::deleted(
                                        ActivityModules::PRE_PATIENTS,
                                        "Removeu o pré-paciente '{$prePatient->name}' da lista de espera da clínica '{$waitingList->clinic?->name}' ao convertê-lo em paciente.",
                                        $prePatient,
                                        [
                                                'clinic' => [
                                                        'old' => [$waitingList->clinic?->name],
                                                        'new' => [],
                                                ],
                                        ],
                                );
                        }

                        $prePatient->prePatientClinics()->delete();
                        $prePatient->waitingLists()->delete();

                        $prePatient->fill([
                                'status' => PrePatient::STATUS_CONVERTED,
                        ]);

                        $changes = ActivityLogService::getChanges($prePatient);

                        $prePatient->save();

                        ActivityLogService::updated(
                                ActivityModules::PRE_PATIENTS,
                                "Converteu o pré-paciente '{$prePatient->name}' em paciente.",
                                $prePatient,
                                $changes,
                        );

                        ActivityLogService::created(
                                ActivityModules::PATIENTS,
                                "Cadastrou o paciente '{$patient->code} - {$patient->name}' a partir do pré-paciente '{$prePatient->name}'.",
                                $patient,
                                ActivityLogService::getCreatedChanges($patient),
                        );

                        return $patient;
                });
        }

        public function availableForClinic(Clinic $clinic)
        {
                return PrePatient::query()
                        ->where('status', PrePatient::STATUS_WAITING)
                        ->whereDoesntHave('waitingLists', function ($query) use ($clinic) {
                                $query->where('clinic_id', $clinic->id);
                        })
                        ->orderBy('name')
                        ->get();
        }
}
