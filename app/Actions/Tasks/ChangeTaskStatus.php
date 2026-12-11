<?php

namespace App\Actions\Tasks;

use App\Enums\TaskStatus;
use App\Events\TaskCompleted;
use App\Events\TaskReopened;
use App\Models\Task;
use Illuminate\Validation\ValidationException;

/**
 * Single place that enforces task state rules:
 * - project tasks need a proof link before they can be marked done,
 * - skipping requires a reason,
 * - timestamps follow the transitions.
 */
final class ChangeTaskStatus
{
    public function handle(Task $task, TaskStatus $status, ?string $skipReason = null): Task
    {
        $previous = $task->status;

        if ($previous === $status) {
            return $task;
        }

        if ($status === TaskStatus::Done && $task->type->requiresProof() && blank($task->proof_url)) {
            throw ValidationException::withMessages([
                'status' => 'Projektovú úlohu nejde uzavrieť bez dôkazu (odkaz na repo, commit alebo demo).',
            ]);
        }

        if ($status === TaskStatus::Skipped && blank($skipReason)) {
            throw ValidationException::withMessages([
                'skip_reason' => 'Pri preskočení uveď dôvod.',
            ]);
        }

        $task->status = $status;
        $task->skip_reason = $status === TaskStatus::Skipped ? trim((string) $skipReason) : null;
        $task->completed_at = $status === TaskStatus::Done ? now() : null;

        if ($status !== TaskStatus::NotStarted) {
            $task->started_at ??= now();
        }

        $task->save();

        if ($status === TaskStatus::Done) {
            TaskCompleted::dispatch($task);
        } elseif ($previous === TaskStatus::Done) {
            TaskReopened::dispatch($task);
        }

        return $task;
    }
}
