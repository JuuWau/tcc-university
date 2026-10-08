<?php

namespace App\Data\Dashboards\Receptionist;

use App\Http\Requests\ReceptionistDashboardAppointmentsRequest;

class ReceptionistDashboardAppointmentsFiltersData
{
        public function __construct(
                public readonly int $page,
                public readonly int $perPage,
                public readonly string $sortField,
                public readonly string $sortDir,
                public readonly ?string $search,
                public readonly ?string $status,
                public readonly ?int $clinicId,
                public readonly ?int $periodId,
                public readonly ?int $universityId,
        ) {}

        public static function fromRequest(
                ReceptionistDashboardAppointmentsRequest $request
        ): self {
                return new self(
                        $request->integer('page', 1),
                        $request->integer('per_page', 10),
                        $request->input('sort_field', 'scheduled_start_at'),
                        $request->input('sort_dir', 'asc'),
                        $request->input('search'),
                        $request->input('status'),
                        $request->input('clinic_id'),
                        $request->input('period_id'),
                        $request->user()?->university_id,
                );
        }
}
