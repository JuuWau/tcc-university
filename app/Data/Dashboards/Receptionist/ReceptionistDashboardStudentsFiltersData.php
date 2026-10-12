<?php

namespace App\Data\Dashboards\Receptionist;

use App\Http\Requests\ReceptionistDashboardStudentsRequest;

class ReceptionistDashboardStudentsFiltersData
{
        public function __construct(
                public readonly int $page,
                public readonly int $perPage,
                public readonly ?string $search,
                public readonly ?string $status,
                public readonly ?int $clinicId,
                public readonly ?int $periodId,
                public readonly ?int $universityId,
        ) {}

        public static function fromRequest(
                ReceptionistDashboardStudentsRequest $request
        ): self {
                return new self(
                        $request->integer('page', 1),
                        $request->integer('per_page', 10),
                        $request->input('search'),
                        $request->input('status'),
                        $request->input('clinic_id'),
                        $request->input('period_id'),
                        $request->user()?->university_id,
                );
        }
}