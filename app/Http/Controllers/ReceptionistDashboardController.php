<?php

namespace App\Http\Controllers;

use App\Data\Dashboards\Receptionist\ReceptionistDashboardAppointmentsFiltersData;
use App\Data\Dashboards\Receptionist\ReceptionistDashboardStudentsFiltersData;
use App\Http\Requests\AppointmentStatusRequest;
use App\Http\Requests\ReceptionistDashboardAppointmentsRequest;
use App\Http\Requests\ReceptionistDashboardStudentsRequest;
use App\Http\Resources\ReceptionistDashboardAppointmentResource;
use App\Http\Resources\ReceptionistDashboardResource;
use App\Http\Resources\ReceptionistDashboardStudentResource;
use App\Models\Appointment;
use App\Services\ReceptionistDashboardService;

class ReceptionistDashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(ReceptionistDashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function receptionist()
    {
        $dashboard = $this->dashboardService->receptionist();

        return new ReceptionistDashboardResource($dashboard);
    }

    public function receptionistAppointments(ReceptionistDashboardAppointmentsRequest $request)
    {
        $appointments = $this->dashboardService->paginateReceptionistAppointments(
            ReceptionistDashboardAppointmentsFiltersData::fromRequest($request)
        );

        return ReceptionistDashboardAppointmentResource::collection(
            $appointments
        );
    }

    public function updateAppointmentStatus(AppointmentStatusRequest $request, Appointment $appointment)
    {
        $appointment = $this->dashboardService->updateAppointmentStatus(
            $appointment,
            $request->string('status')->toString()
        );

        return response()->json([
            'data' => [
                'id' => $appointment->id,
                'status' => $appointment->status,
            ],
        ]);
    }

    public function receptionistStudents(ReceptionistDashboardStudentsRequest $request)
    {
        $filters = ReceptionistDashboardStudentsFiltersData::fromRequest($request);

        $students = $this->dashboardService->paginateReceptionistStudents($filters);

        return ReceptionistDashboardStudentResource::collection($students);
    }
}
