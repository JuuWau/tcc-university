<?php

namespace App\Http\Controllers;

use App\Data\Attendance\AttendanceClinicsTableFiltersData;
use App\Http\Requests\AttendanceClinicsTableRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Http\Resources\AttendanceClinicResource;
use App\Http\Resources\AttendanceDateResource;
use App\Http\Resources\AttendanceStudentResource;
use App\Models\AttendanceReopening;
use App\Models\Clinic;
use App\Models\Role;
use App\Models\ScheduleSlot;
use App\Services\AttendanceService;
use App\Services\ClinicService;
use App\Services\PeriodService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class AttendanceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected AttendanceService $attendanceService,
        protected ClinicService $clinicService,
        protected PeriodService $periodService,
    ) {}

    public function clinics(Request $request)
    {
        return Inertia::render('attendance/AttendanceClinics', [
            'canReviewReopenings' => $request->user()->hasRole(Role::ADMIN) && $request->user()->can('attendance.update'),
        ]);
    }

    public function clinicsTable(AttendanceClinicsTableRequest $request)
    {
        $user = request()->user();

        $clinics = $this->attendanceService->listAvailableClinics(
            $user,
            AttendanceClinicsTableFiltersData::fromRequest($request),
        );

        return AttendanceClinicResource::collection($clinics);
    }

    public function showClinic(Request $request, Clinic $clinic)
    {
        $user = $request->user();

        if ($clinic->university_id !== $user->university_id) {
            abort(404);
        }

        return Inertia::render('attendance/AttendanceClinic', [
            'clinic' => (new AttendanceClinicResource($clinic))->resolve(),
            'periods' => $this->periodService->getPeriodsByClinic(
                $clinic,
                $request->user()
            ),
            'initialPeriodId' => $request->filled('period_id')
                ? $request->integer('period_id')
                : null,
            'initialSlotId' => $request->filled('slot_id')
                ? $request->integer('slot_id')
                : null,
            'reopeningReasons' => AttendanceReopening::REASONS,
        ]);
    }

    public function clinicAttendance(Request $request, Clinic $clinic)
    {
        $universityId = $request->user()?->university_id;

        if (! $universityId || $clinic->university_id !== $universityId) {
            abort(404);
        }

        return Inertia::render('attendance/AttendanceClinic', [
            'clinic' => new AttendanceClinicResource($clinic),
            'periods' => $this->periodService->getPeriods($universityId),
            'reopeningReasons' => AttendanceReopening::REASONS,
        ]);
    }

    public function getDates(Request $request, Clinic $clinic): JsonResponse
    {
        if ($clinic->university_id !== $request->user()->university_id) {
            abort(404);
        }

        $periodId = $request->integer('period_id');

        return response()->json([
            'dates' => AttendanceDateResource::collection(
                $this->attendanceService->getAvailableDates(
                    $clinic,
                    $periodId,
                    $request->user()
                )
            )->resolve(),
        ]);
    }

    public function getStudents(Request $request, ScheduleSlot $slot): JsonResponse
    {
        $this->authorize('viewAttendance', $slot);
        $user = $request->user();
        $canUpdate = $user->can('attendance.update');
        $students = $this->attendanceService->getStudents($slot);
        $reopening = $user->hasRole(Role::PROFESSOR) && ! $user->hasRole(Role::ADMIN)
            ? $slot->attendanceReopenings()->where('requested_by', $user->id)->latest('id')->first()
            : null;
        $reopeningStatus = $reopening?->displayStatus();

        return response()->json([
            'students' => AttendanceStudentResource::collection($students)->resolve(),
            'revision' => $this->attendanceService->revision($students),
            'editable' => $canUpdate && $user->can('updateAttendance', $slot),
            'can_request_reopening' => $canUpdate && $user->can('requestAttendanceReopening', $slot)
                && ! in_array($reopeningStatus, [AttendanceReopening::PENDING, AttendanceReopening::APPROVED], true),
            'reopening' => $reopening ? [
                'status' => $reopeningStatus,
                'expires_at' => $reopening->expires_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function updateAttendance(UpdateAttendanceRequest $request, ScheduleSlot $slot): JsonResponse
    {
        try {
            $revision = $this->attendanceService->updateAttendance(
                $slot,
                $request->user(),
                $request->validated()
            );

            return response()->json([
                'message' => 'Presença salva com sucesso.',
                'revision' => $revision,
            ]);
        } catch (AuthorizationException|HttpExceptionInterface|ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Erro ao salvar presença.',
            ], 422);
        }
    }
}
