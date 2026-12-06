<?php

namespace App\Jobs;

use App\Enums\AssignmentStatus;
use App\Models\OrderAssignment;
use App\Services\Dispatch\DispatchEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class HandleAssignmentTimeoutJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $assignmentId
    ) {}

    public function handle(DispatchEngine $dispatchEngine): void
    {
        $assignment = OrderAssignment::find($this->assignmentId);

        if (! $assignment || $assignment->status !== AssignmentStatus::OFFERED) {
            return;
        }

        $dispatchEngine->handleTimeoutOrRejection(
            assignment: $assignment,
            reason: 'انتهت مهلة القبول (45 ثانية) دون استجابة الكابتن (BR-04)',
            isExpired: true
        );
    }
}