<?php

namespace App\Data\Students;

use App\Http\Requests\TableStudentRequest;

class StudentTableFiltersData
{
        public function __construct(
                public readonly int $page,
                public readonly int $perPage,
                public readonly string $sortField,
                public readonly string $sortDir,
                public readonly string $status,
                public readonly ?string $search,
                public readonly ?int $periodId,
                public readonly int $universityId,
                public readonly ?int $calendarYear = null,
        ) {}

        public static function fromRequest(TableStudentRequest $request): self
        {
                return new self(
                        $request->integer('page', 1),
                        $request->integer('per_page', 10),
                        $request->input('sort_field', 'created_at'),
                        $request->input('sort_dir', 'desc'),
                        $request->input('status', 'all'),
                        $request->input('search'),
                        $request->filled('period_id') ? $request->integer('period_id') : null,
                        $request->user()?->university_id,
                        $request->filled('calendar_year') ? $request->integer('calendar_year') : null,
                );
        }
}
