<?php

namespace App\Data\Dashboards\Admin;

use App\Http\Requests\DashboardRequest;

class DashboardFiltersData
{
        public function __construct(
                public readonly string $period,
                public readonly ?string $startDate,
                public readonly ?string $endDate,
                public readonly ?int $universityId,
        ) {}

        public static function fromRequest(DashboardRequest $request): self
        {
                return new self(
                        $request->input('period', 'month'),
                        $request->input('start_date'),
                        $request->input('end_date'),
                        $request->user()?->university_id,
                );
        }
}
