<?php

namespace App\Data\Dashboards\Student;

use App\Http\Requests\StudentDashboardPatientsRequest;

class StudentDashboardPatientsFiltersData
{
    public function __construct(
        public readonly int $page,
        public readonly int $perPage,
        public readonly string $sortField,
        public readonly string $sortDir,
    ) {}

    public static function fromRequest(StudentDashboardPatientsRequest $request): self
    {
        return new self(
            $request->integer('page', 1),
            $request->integer('per_page', 10),
            $request->input('sort_field', 'name'),
            $request->input('sort_dir', 'asc'),
        );
    }
}
