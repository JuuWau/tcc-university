<?php

namespace App\Data\Dashboards\Admin;

use App\Http\Requests\DashboardAppointmentsTableRequest;

class DashboardAppointmentsTableFiltersData
{
        public function __construct(
                public readonly int $page,
                public readonly int $perPage,
                public readonly string $sortField,
                public readonly string $sortDir,
                public readonly ?string $search,
                public readonly string $period,
                public readonly ?string $startDate,
                public readonly ?string $endDate,
                public readonly ?int $universityId,
        ) {}

        public static function fromRequest(DashboardAppointmentsTableRequest $request): self 
        {
                return new self(
                        $request->integer('page', 1),
                        $request->integer('per_page', 10),
                        $request->input('sort_field', 'scheduled_start_at'),
                        $request->input('sort_dir', 'desc'),
                        $request->input('search'),
                        $request->input('period', 'month'),
                        $request->input('start_date'),
                        $request->input('end_date'),
                        $request->user()?->university_id,
                );
        }
}
