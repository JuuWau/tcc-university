<?php

namespace App\Data\Patients;

use App\Http\Requests\PatientSchedulesRequest;

class PatientSchedulesFiltersData
{
    public function __construct(
        public readonly int $patientId,
        public readonly int $page,
        public readonly int $perPage,
        public readonly ?string $section,
    ) {}

    public static function fromRequest(PatientSchedulesRequest $request, int $patientId): self
    {
        return new self(
            $patientId,
            $request->integer('page', 1),
            $request->integer('per_page', 10),
            $request->validated('section'),
        );
    }
}
