<?php

namespace App\Services;

use App\Constants\ActivityModules;
use App\Data\ClinicsManagement\ClinicManagementIndexFiltersData;
use App\Data\ClinicsManagement\ClinicManagementTableFiltersData;
use App\Models\Clinic;
use App\Models\ClinicWaitingList;
use App\Models\Patient;
use App\Models\PatientClinic;
use App\Models\PrePatient;
use App\Models\PrePatientClinic;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ClinicManagementService
{
    public function listClinics(ClinicManagementIndexFiltersData $filters): LengthAwarePaginator
    {
        return Clinic::query()
            ->select([
                'id',
                'name',
            ])
            ->where('university_id', $filters->universityId)
            ->when($filters->search, function ($query) use ($filters) {
                $query->where(
                    'name',
                    'like',
                    '%' . $filters->search . '%'
                );
            })
            ->withCount([
                'prePatientClinics as active_patients_count',
                'waitingList as waiting_patients_count',
            ])
            ->orderBy('name')
            ->paginate(
                $filters->perPage,
                ['*'],
                'page',
                $filters->page
            );
    }

    public function paginate(Clinic $clinic, ClinicManagementTableFiltersData $filters): LengthAwarePaginator
    {
        $query = $filters->status === 'waiting'
            ? $clinic->waitingList()
            : $clinic->prePatientClinics();

        $query->with('clinic');

        if ($filters->search) {
            $query->whereHas('prePatient', function ($q) use ($filters) {
                $q->where(
                    'name',
                    'ilike',
                    "%{$filters->search}%"
                );
            });
        }

        $query->orderBy('enrolled_at', 'asc');

        return $query->paginate(
            $filters->perPage,
            ['*'],
            'page',
            $filters->page
        );
    }

    public function enrollPatient(Clinic $clinic, array $data): PrePatientClinic
    {
        return DB::transaction(function () use ($clinic, $data) {
            $prePatient = PrePatient::find($data['pre_patient_id']);

            if (!$prePatient) {
                throw new \Exception('Pré-paciente não encontrado.');
            }

            $patientClinic = PrePatientClinic::withTrashed()
                ->where('clinic_id', $clinic->id)
                ->where('pre_patient_id', $prePatient->id)
                ->first();

            if ($patientClinic && !$patientClinic->trashed()) {
                throw new \Exception(
                    'Pré-paciente já está inscrito nessa clínica.'
                );
            }

            $restored = $patientClinic !== null;

            if ($restored) {
                $patientClinic->restore();
                $patientClinic->enrolled_at = now();
                $patientClinic->save();
            } else {
                $patientClinic = PrePatientClinic::create([
                    'clinic_id' => $clinic->id,
                    'pre_patient_id' => $prePatient->id,
                    'enrolled_at' => now(),
                ]);
            }

            ClinicWaitingList::where('clinic_id', $clinic->id)
                ->where('pre_patient_id', $prePatient->id)
                ->delete();

            if ($restored) {
                ActivityLogService::updated(
                    ActivityModules::PATIENTS,
                    "Pré-paciente {$prePatient->name} reinscrito na clínica '{$clinic->name}'.",
                    $patientClinic,
                    ['status' => ['old' => 'removido', 'new' => 'inscrito']],
                );
            } else {
                $changes = ActivityLogService::getCreatedChanges($patientClinic);

                ActivityLogService::trackBelongsToChange(
                    $changes,
                    'clinic_id',
                    'clínica',
                    Clinic::class,
                    null,
                    $clinic->id,
                    fn (Clinic $clinic) => $clinic->name ?? "ID: {$clinic->id}",
                );

                ActivityLogService::trackBelongsToChange(
                    $changes,
                    'pre_patient_id',
                    'pré-paciente',
                    PrePatient::class,
                    null,
                    $prePatient->id,
                    fn (PrePatient $prePatient) => $prePatient->name ?? "ID: {$prePatient->id}",
                );

                ActivityLogService::created(
                    ActivityModules::PATIENTS,
                    "Pré-paciente {$prePatient->name} inscrito na clínica '{$clinic->name}'.",
                    $patientClinic,
                    $changes,
                );
            }

            return $patientClinic;
        });
    }

    public function removeEnrollment(Clinic $clinic, PrePatient $prePatient): void 
    {
        DB::transaction(function () use ($clinic, $prePatient) {
            $waitingList = PrePatientClinic::where('clinic_id', $clinic->id)
                ->where('pre_patient_id', $prePatient->id)
                ->first();

            if (!$waitingList) {
                throw new \Exception('Inscrição não encontrada.');
            }

            $changes = ActivityLogService::getCreatedChanges($waitingList);

            ActivityLogService::trackRelationChanges(
                $changes,
                'clínica',
                [$clinic->name],
                [],
            );

            ActivityLogService::trackBelongsToChange(
                $changes,
                'pre_patient_id',
                'pré-paciente',
                PrePatient::class,
                $prePatient->id,
                null,
                fn(PrePatient $prePatient) =>
                $prePatient->name ?? "ID: {$prePatient->id}",
            );

            $waitingList->delete();

            ActivityLogService::deleted(
                ActivityModules::PATIENTS,
                "Inscrição do pré-paciente '{$prePatient->name}' removida da lista de espera da clínica '{$clinic->name}'.",
                $waitingList,
                $changes,
            );
        });
    }


    public function storeWaitingList(Clinic $clinic, array $prePatientIds): void
    {
        DB::transaction(function () use ($clinic, $prePatientIds) {
            $prePatients = PrePatient::query()
                ->whereIn('id', array_unique($prePatientIds))
                ->get()
                ->keyBy('id');

            foreach (array_unique($prePatientIds) as $prePatientId) {
                $prePatient = $prePatients->get($prePatientId);

                if (
                    ! $prePatient
                    || $prePatient->status !== PrePatient::STATUS_WAITING
                    || PrePatientClinic::query()
                        ->where('clinic_id', $clinic->id)
                        ->where('pre_patient_id', $prePatient->id)
                        ->exists()
                ) {
                    continue;
                }

                $waitingList = ClinicWaitingList::withTrashed()
                    ->where('clinic_id', $clinic->id)
                    ->where('pre_patient_id', $prePatient->id)
                    ->first();

                if ($waitingList && ! $waitingList->trashed()) {
                    continue;
                }

                if ($waitingList) {
                    $waitingList->restore();
                    $waitingList->enrolled_at = now();
                    $waitingList->save();

                    ActivityLogService::updated(
                        ActivityModules::PATIENTS,
                        "Pré-paciente {$prePatient->name} voltou à lista de espera da clínica '{$clinic->name}'.",
                        $waitingList,
                        ['status' => ['old' => 'removido', 'new' => 'aguardando']],
                    );

                    continue;
                }

                $waitingList = ClinicWaitingList::create([
                    'clinic_id' => $clinic->id,
                    'pre_patient_id' => $prePatient->id,
                    'enrolled_at' => now(),
                ]);

                $changes = ActivityLogService::getCreatedChanges($waitingList);

                ActivityLogService::trackRelationChanges(
                    $changes,
                    'clínica',
                    [],
                    [$clinic->name],
                );

                ActivityLogService::trackBelongsToChange(
                    $changes,
                    'pre_patient_id',
                    'pré-paciente',
                    PrePatient::class,
                    null,
                    $prePatient->id,
                    fn (PrePatient $prePatient) => $prePatient->name ?? "ID: {$prePatient->id}",
                );

                ActivityLogService::created(
                    ActivityModules::PATIENTS,
                    "Pré-paciente {$prePatient->name} adicionado à lista de espera da clínica '{$clinic->name}'.",
                    $waitingList,
                    $changes,
                );
            }
        });
    }

}
