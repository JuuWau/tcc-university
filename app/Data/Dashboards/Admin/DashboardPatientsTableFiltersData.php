<?php

namespace App\Data\Dashboards\Admin;

use App\Http\Requests\DashboardPatientsTableRequest;

class DashboardPatientsTableFiltersData
{
        public function __construct(
                public readonly int $page,
                public readonly int $perPage,
                public readonly string $sortField,
                public readonly string $sortDir,
                public readonly string $period,
                public readonly ?string $startDate,
                public readonly ?string $endDate,
                public readonly ?int $universityId,
        ) {}

        public static function fromRequest(
                DashboardPatientsTableRequest $request
        ): self {
                return new self(
                        $request->integer('page', 1),
                        $request->integer('per_page', 10),
                        $request->input('sort_field', 'created_at'),
                        $request->input('sort_dir', 'desc'),
                        $request->input('period', 'month'),
                        $request->input('start_date'),
                        $request->input('end_date'),
                        $request->user()?->university_id,
                );
        }
}
