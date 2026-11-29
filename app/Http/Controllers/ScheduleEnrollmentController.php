<?php

namespace App\Http\Controllers;

use App\Data\SchedulesEnrollment\OpenClinicsSchedulesEnrollmentFiltersData;
use App\Http\Requests\EnrollMultipleSlotsRequest;
use App\Http\Requests\EnrollSlotRequest;
use App\Http\Requests\OpenClinicsSchedulesEnrollmentRequest;
use App\Http\Requests\TableOpenClinicSchedulesRequest;
use App\Data\ScheduleSlot\OpenClinicSchedulesTableFiltersData;
use App\Http\Requests\RemoveStudentFromSlotRequest;
use App\Http\Requests\SlotStudentsRequest;
use App\Http\Requests\StoreStudentsToScheduleEnrollmentRequest;
use App\Models\Clinic;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\User;
use App\Services\ClinicService;
use App\Services\PeriodService;
use App\Services\ScheduleSlotService;
use App\Services\UserService;
use App\Services\ScheduleEnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ScheduleEnrollmentController extends Controller
{
    public function __construct(
        protected ScheduleSlotService $scheduleSlotService,
        protected ClinicService $clinicService,
        protected PeriodService $periodService,
        protected UserService $userService,
        protected ScheduleEnrollmentService $scheduleEnrollmentService,
    ) {}

    public function store(StoreStudentsToScheduleEnrollmentRequest $request): JsonResponse
    {
        $universityId = $request->user()?->university_id;

        if (! $universityId) {
            return response()->json([
                'message' => 'Universidade não encontrada.'
            ], 404);
        }

        $this->scheduleEnrollmentService->attachStudents(
            $request->schedule_slot_ids,
            $request->student_ids,
            $universityId
        );

        return response()->json([
            'message' => 'Estudantes adicionados com sucesso.',
        ]);
    }

    public function openClinicsSchedullesEnrollmentManagement()
    {
        return Inertia::render(
            'schedules-enrollment/OpenClinicsSchedulesEnrollmentManagement'
        );
    }

    public function openClinicsSchedullesEnrollmentTable(OpenClinicsSchedulesEnrollmentRequest $request) {
        $user = request()->user();

        $universityId = $user?->university_id;
        $periodId = $this->periodService->getIdByUserId($user?->id);
        $studentId = $user?->student?->id;

        if (!$universityId || !$periodId) {
            return response()->json([
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $request->integer('per_page', 12),
                'total' => 0,
            ]);
        }

        $clinics = $this->scheduleSlotService->getOpenClinicsForStudentPeriod(
            $universityId,
            $periodId,
            $studentId,
            OpenClinicsSchedulesEnrollmentFiltersData::fromRequest($request),
        );

        return response()->json($clinics);
    }

    public function clinicOpenSchedulesEnrollment(Request $request, Clinic $clinic)
    {
        $universityId = $request->user()?->university_id;

        if (! $universityId || $clinic->university_id !== $universityId) {
            abort(404);
        }

        $student = $request->user()?->student;
        $studentId = $student?->id;
        $periodId = $student
            ? $student->currentPeriod()->value('period_id')
            : ($request->integer('period_id') ?: null);
        $date = $request->input('date');

        $payload = $this->scheduleSlotService->listOpenSchedulesForClinic(
            $universityId,
            $clinic->id,
            $periodId,
            $date ?: null,
            $studentId,
        );

        return Inertia::render('schedules-enrollment/OpenClinicSchedulesEnrollment', [
            'clinic' => $payload['clinic'] ?? [
                'id' => $clinic->id,
                'name' => $clinic->name,
            ],

            'periods' => $payload['periods'] ?? [],
            'slots' => [],

            'responsible' => $this->userService->getResponsible($universityId),

            'filters' => [
                'period_id' => $periodId,
                'date' => $date,
            ],
        ]);
    }

    public function clinicOpenSchedulesEnrollmentTable(
        TableOpenClinicSchedulesRequest $request,
        Clinic $clinic
    ) {
        $universityId = $request->user()?->university_id;

        if (! $universityId || $clinic->university_id !== $universityId) {
            abort(404);
        }

        $student = $request->user()?->student;

        if ($student) {
            $periodId = $student->currentPeriod()->value('period_id');

            if (! $periodId) {
                return response()->json([
                    'slots' => [
                        'data' => [],
                        'current_page' => $request->integer('page', 1),
                        'last_page' => 1,
                        'per_page' => $request->integer('per_page', 10),
                        'total' => 0,
                    ],
                ]);
            }

            $request->merge([
                'period_id' => $periodId,
            ]);
        }

        $filters = OpenClinicSchedulesTableFiltersData::fromRequest(
            $request,
            $clinic->id,
            $student?->id,
        );

        $payload = $this->scheduleSlotService->paginate($filters);

        return response()->json($payload);
    }

    public function slotStudents(SlotStudentsRequest $request, ScheduleSlot $slot)
    {
        $students = $this->scheduleEnrollmentService
            ->getSlotStudents($slot);

        return response()->json($request->boolean('include_capacity') ? [
            'available_slots' => $slot->available_slots,
            'students' => $students,
        ] : $students);
    }

    public function removeStudentFromSlot(RemoveStudentFromSlotRequest $request, ScheduleSlot $slot, Student $student)
    {
        $this->scheduleEnrollmentService->removeStudentFromSlot(
            $slot->id,
            $student->id
        );

        return response()->json([
            'message' => 'Aluno removido com sucesso'
        ]);
    }

    public function enrollMultipleSlots(EnrollMultipleSlotsRequest $request): JsonResponse
    {
        $user = $request->user();

        $studentId = $user?->student?->id;
        $universityId = $user?->university_id;

        if (! $studentId || ! $universityId) {
            return response()->json([
                'message' => 'Aluno não encontrado.'
            ], 422);
        }

        $this->scheduleEnrollmentService->enrollMultipleSlots(
            $request->slot_ids,
            $studentId,
            $universityId
        );

        return response()->json([
            'message' => 'Inscrição realizada com sucesso.'
        ]);
    }

    public function enrollSlot(EnrollSlotRequest $request): JsonResponse
    {
        $user = $request->user();

        $studentId = $user?->student?->id;
        $universityId = $user?->university_id;

        if (! $studentId || ! $universityId) {
            return response()->json([
                'message' => 'Aluno não encontrado.'
            ], 422);
        }

        $this->scheduleEnrollmentService->enrollSlot(
            $request->slot_id,
            $studentId,
            $universityId
        );

        return response()->json([
            'message' => 'Inscrição realizada com sucesso.'
        ]);
    }
}
