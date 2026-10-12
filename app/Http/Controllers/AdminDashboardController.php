<?php

namespace App\Http\Controllers;

use App\Data\Dashboards\Admin\DashboardAppointmentsTableFiltersData;
use App\Data\Dashboards\Admin\DashboardFiltersData;
use App\Data\Dashboards\Admin\DashboardPatientsTableFiltersData;
use App\Data\Dashboards\Admin\DashboardStudentsTableFiltersData;
use App\Http\Requests\DashboardAppointmentsTableRequest;
use App\Http\Requests\DashboardPatientsTableRequest;
use App\Http\Requests\DashboardRequest;
use App\Http\Requests\DashboardStudentsTableRequest;
use App\Http\Resources\AdminDashboardResource;
use App\Http\Resources\DashboardAppointmentsTableResource;
use App\Http\Resources\DashboardPatientsTableResource;
use App\Http\Resources\DashboardStudentsTableResource;
use App\Services\AdminDashboardService;

class AdminDashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(AdminDashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function admin(DashboardRequest $request)
    {
        $dashboard = $this->dashboardService->admin(
            DashboardFiltersData::fromRequest($request)
        );

        return new AdminDashboardResource($dashboard);
    }

    public function appointments(DashboardAppointmentsTableRequest $request)
    {
        $appointments = $this->dashboardService->paginateAppointments(
            DashboardAppointmentsTableFiltersData::fromRequest($request)
        );

        return DashboardAppointmentsTableResource::collection($appointments);
    }

    public function students(DashboardStudentsTableRequest $request)
    {
        $students = $this->dashboardService->paginateStudents(
            DashboardStudentsTableFiltersData::fromRequest($request)
        );

        return DashboardStudentsTableResource::collection($students);
    }

    public function patients(DashboardPatientsTableRequest $request)
    {
        $patients = $this->dashboardService->paginatePatients(
            DashboardPatientsTableFiltersData::fromRequest($request)
        );

        return DashboardPatientsTableResource::collection($patients);
    }
}
