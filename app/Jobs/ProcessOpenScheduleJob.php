<?php

namespace App\Jobs;

use App\Models\ScheduleSlot;
use App\Services\ScheduleEnrollmentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessOpenScheduleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public array $slots,
        public array $data
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ScheduleEnrollmentService $enrollmentService): void
    {
        if (empty($this->data['allow_student_enrollment'])) {
            return;
        }

        DB::transaction(function () use ($enrollmentService) {
            $slots = ScheduleSlot::query()
                ->whereKey(collect($this->slots)->pluck('id')->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($slots as $slot) {
                $enrollmentService->enrollPeriodStudents($slot);
            }
        });
    }
}
