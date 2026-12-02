<?php

namespace App\Data\Students;

use App\Http\Requests\StudentAppointmentsRequest;

class StudentAppointmentsFiltersData
{
    public function __construct(
        public readonly int $studentId,
        public readonly int $page,
        public readonly int $perPage,
        public readonly ?string $section,
    ) {}

    public static function fromRequest(StudentAppointmentsRequest $request, int $studentId): self
    {
        return new self(
            $studentId,
            $request->integer('page', 1),
            $request->integer('per_page', 10),
            $request->validated('section'),
        );
    }
}
