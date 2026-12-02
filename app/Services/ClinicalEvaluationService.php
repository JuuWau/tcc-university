<?php

namespace App\Services;

use App\Constants\ActivityModules;
use App\Models\ClinicalEvaluation;
use App\Models\Patient;
use App\Models\Procedure;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClinicalEvaluationService
{
    public function list(Patient $patient, int $page, int $perPage): LengthAwarePaginator
    {
        return $patient->evaluations()
            ->with([
                'user.person',
                'items.procedure.specialty',
            ])
            ->orderByDesc('evaluated_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function latest(Patient $patient): ?ClinicalEvaluation
    {
        return $patient->evaluations()
            ->orderByDesc('evaluated_at')
            ->orderByDesc('id')
            ->first();
    }

    public function procedures(Patient $patient): Collection
    {
        return Procedure::query()
            ->where('university_id', $patient->university_id)
            ->with('specialty:id,name')
            ->orderBy('name')
            ->get();
    }

    public function create(Patient $patient, array $data, User $user): ClinicalEvaluation
    {
        return DB::transaction(function () use ($patient, $data, $user) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($patient->id);

            $evaluation = $patient->evaluations()->create([
                'university_id' => $patient->university_id,
                'user_id' => $user->id,
                'status' => ClinicalEvaluation::STATUS_DRAFT,
                'complaint' => $data['complaint'] ?? null,
                'history' => $data['history'] ?? null,
                'medications' => $data['medications'] ?? null,
                'allergies' => $data['allergies'] ?? null,
                'notes' => $data['notes'] ?? null,
                'evaluated_at' => now(),
            ]);

            $this->syncItems($evaluation, $data['items'] ?? []);
            $evaluation = $this->load($evaluation);

            $changes = ActivityLogService::getCreatedChanges($evaluation);
            $this->trackItems($changes, [], $evaluation);

            ActivityLogService::created(
                ActivityModules::PATIENTS,
                "Criou uma avaliação clínica do paciente '{$patient->name}'.",
                $patient,
                $changes,
            );

            return $evaluation;
        });
    }

    public function update(ClinicalEvaluation $evaluation, array $data, User $user): ClinicalEvaluation
    {
        abort_unless($evaluation->canBeManagedBy($user), 403);

        return DB::transaction(function () use ($evaluation, $data) {
            $patient = $evaluation->patient;
            $oldItems = $this->itemLabels($evaluation);
            $completing = (bool) ($data['complete'] ?? false);

            $evaluation->fill([
                'complaint' => $data['complaint'] ?? null,
                'history' => $data['history'] ?? null,
                'medications' => $data['medications'] ?? null,
                'allergies' => $data['allergies'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($completing) {
                $evaluation->status = ClinicalEvaluation::STATUS_COMPLETED;
                $evaluation->completed_at = now();
            }

            $changes = ActivityLogService::getChanges($evaluation);
            $evaluation->save();

            $this->syncItems($evaluation, $data['items'] ?? []);
            $evaluation = $this->load($evaluation);
            $this->trackItems($changes, $oldItems, $evaluation);

            if ($changes !== []) {
                ActivityLogService::updated(
                    ActivityModules::PATIENTS,
                    $completing
                        ? "Concluiu a avaliação clínica do paciente '{$patient->name}'."
                        : "Atualizou a avaliação clínica do paciente '{$patient->name}'.",
                    $patient,
                    $changes,
                );
            }

            return $evaluation;
        });
    }

    public function delete(ClinicalEvaluation $evaluation, User $user): void
    {
        abort_unless($evaluation->canBeManagedBy($user), 403);

        DB::transaction(function () use ($evaluation) {
            $patient = $evaluation->patient;

            $evaluation->items()->delete();
            $evaluation->delete();

            ActivityLogService::deleted(
                ActivityModules::PATIENTS,
                "Removeu a avaliação clínica do paciente '{$patient->name}'.",
                $patient,
            );
        });
    }

    private function load(ClinicalEvaluation $evaluation): ClinicalEvaluation
    {
        return $evaluation->load([
            'user.person',
            'items.procedure.specialty',
        ]);
    }

    private function syncItems(ClinicalEvaluation $evaluation, array $items): void
    {
        $evaluation->items()->delete();

        foreach ($items as $item) {
            $evaluation->items()->create([
                'procedure_id' => $item['procedure_id'],
                'tooth' => $item['tooth'] ?? null,
                'note' => $item['note'] ?? null,
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function itemLabels(ClinicalEvaluation $evaluation): array
    {
        $evaluation->loadMissing('items.procedure');

        return $evaluation->items
            ->map(function ($item) {
                $tooth = $item->tooth ?: 'Geral';
                $name = $item->procedure?->name ?? 'Procedimento';
                $note = $item->note ? " ({$item->note})" : '';

                return "{$tooth} · {$name}{$note}";
            })
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  array<int, string>  $oldItems
     */
    private function trackItems(array &$changes, array $oldItems, ClinicalEvaluation $evaluation): void
    {
        ActivityLogService::trackRelationChanges(
            $changes,
            'procedimentos',
            $oldItems,
            $this->itemLabels($evaluation),
        );
    }
}
