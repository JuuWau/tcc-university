<?php

namespace App\Data\Students;

use App\Http\Requests\StudentClinicAttendanceRequest;

class StudentClinicAttendanceFiltersData
{
    public function __construct(
        public readonly int $page,
        public readonly int $perPage,
    ) {}

    public static function fromRequest(StudentClinicAttendanceRequest $request): self
    {
        return new self(
            $request->integer('page', 1),
            $request->integer('per_page', 10),
        );
    }
}
