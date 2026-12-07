<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceReopeningListRequest;
use App\Http\Requests\ReviewAttendanceReopeningRequest;
use App\Http\Requests\StoreAttendanceReopeningRequest;
use App\Http\Resources\AttendanceReopeningResource;
use App\Models\AttendanceReopening;
use App\Models\ScheduleSlot;
use App\Services\AttendanceReopeningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceReopeningController extends Controller
{
    public function __construct(private AttendanceReopeningService $service) {}

    public function index(AttendanceReopeningListRequest $request): AnonymousResourceCollection
    {
        return AttendanceReopeningResource::collection($this->service->paginate(
            $request->user(),
            $request->validated('view') === 'history',
        ));
    }

    public function store(StoreAttendanceReopeningRequest $request, ScheduleSlot $slot): JsonResponse
    {
        $this->service->request($slot, $request->user(), $request->validated());

        return response()->json(['message' => 'Solicitação de reabertura enviada.'], 201);
    }

    public function update(ReviewAttendanceReopeningRequest $request, AttendanceReopening $reopening): JsonResponse
    {
        $decision = $request->validated('decision');
        $this->service->review($reopening, $request->user(), $decision);

        return response()->json(['message' => $decision === AttendanceReopening::APPROVED
            ? 'Chamada reaberta por 24 horas.'
            : 'Solicitação recusada.']);
    }
}
