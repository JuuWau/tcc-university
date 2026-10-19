<?php

namespace App\Http\Resources;

use App\Models\ClinicalEvaluation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicalEvaluationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ClinicalEvaluation $evaluation */
        $evaluation = $this->resource;
        $user = $request->user();

        return [
            'id' => $this->id,
            'status' => $this->status,
            'date' => $this->evaluated_at?->format('d/m/Y'),
            'time' => $this->evaluated_at?->format('H:i'),
            'author' => $this->user?->person?->name ?? $this->user?->email,
            'can_manage' => $user instanceof User && $evaluation->canBeManagedBy($user),
            'complaint' => $this->complaint,
            'history' => $this->history,
            'medications' => $this->medications,
            'allergies' => $this->allergies,
            'notes' => $this->notes,
            'items' => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'tooth' => $item->tooth,
                'note' => $item->note,
                'procedure' => [
                    'id' => $item->procedure_id,
                    'name' => $item->procedure?->name ?? 'Procedimento removido',
                    'specialty' => $item->procedure?->specialty?->name,
                ],
            ])->values()->all(),
        ];
    }
}
