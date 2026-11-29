<?php

namespace App\Http\Resources;

use App\Models\PrePatientClinic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicManagementPrePatientResource extends JsonResource
{
	public function toArray(Request $request): array
	{
		return [
			'id' => $this->id,
			'pre_patient_id' => $this->pre_patient_id,
			'name' => $this->prePatient?->name,
			'cpf' => $this->prePatient?->cpf,
			'phone' => $this->prePatient?->phone,
			'status' => $this->resource instanceof PrePatientClinic
				? 'enrolled'
				: 'waiting',
			'enrolled_at' => $this->enrolled_at,
		];
	}
}