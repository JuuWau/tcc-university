<?php

namespace App\Http\Controllers;

use App\Data\Dashboards\Student\StudentDashboardAppointmentsFiltersData;
use App\Data\Dashboards\Student\StudentDashboardPatientsFiltersData;
use App\Http\Requests\StudentDashboardAppointmentsRequest;
use App\Http\Requests\StudentDashboardPatientsRequest;
use App\Http\Requests\StudentDashboardRequest;
use App\Http\Resources\StudentDashboardAppointmentResource;
use App\Http\Resources\StudentDashboardPatientResource;
use App\Http\Resources\StudentDashboardResource;
use App\Services\StudentDashboardService;

class StudentDashboardController extends Controller
{
    public function __construct(
        protected StudentDashboardService $dashboardService,
    ) {}

    public function student(StudentDashboardRequest $request)
    {
        $dashboard = $this->dashboardService->dashboard($request->user());

        return new StudentDashboardResource($dashboard);
    }

    public function appointments(StudentDashboardAppointmentsRequest $request)
    {
        $appointments = $this->dashboardService->paginateAppointments(
            $request->user(),
            StudentDashboardAppointmentsFiltersData::fromRequest($request),
        );

        return StudentDashboardAppointmentResource::collection($appointments);
    }

    public function patients(StudentDashboardPatientsRequest $request)
    {
        $patients = $this->dashboardService->paginatePatients(
            $request->user(),
            StudentDashboardPatientsFiltersData::fromRequest($request),
        );

        return StudentDashboardPatientResource::collection($patients);
    }
}
