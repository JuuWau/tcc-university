<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfessorDashboardRequest;
use App\Http\Requests\ProfessorDashboardSessionAppointmentsRequest;
use App\Http\Requests\ProfessorDashboardUpcomingSessionsRequest;
use App\Http\Resources\ProfessorDashboardResource;
use App\Http\Resources\ProfessorDashboardAppointmentResource;
use App\Http\Resources\ProfessorDashboardUpcomingSessionResource;
use App\Services\ProfessorDashboardService;
use App\Models\ScheduleSlot;

class ProfessorDashboardController extends Controller
{
    public function __construct(
        protected ProfessorDashboardService $dashboardService,
    ) {}

    public function professor(ProfessorDashboardRequest $request)
    {
        $dashboard = $this->dashboardService->professor($request->user());

        return new ProfessorDashboardResource($dashboard);
    }

    public function appointments(ProfessorDashboardSessionAppointmentsRequest $request, ScheduleSlot $slot) 
    {
        $appointments = $this->dashboardService->appointmentsForSession(
            $request->user(),
            $slot,
            $request->integer('per_page', 10),
        );

        return ProfessorDashboardAppointmentResource::collection($appointments);
    }

    public function upcomingSessions(ProfessorDashboardUpcomingSessionsRequest $request)
    {
        $sessions = $this->dashboardService->upcomingSessions(
            $request->user(),
            $request->integer('per_page', 5),
        );

        return ProfessorDashboardUpcomingSessionResource::collection($sessions);
    }
}
