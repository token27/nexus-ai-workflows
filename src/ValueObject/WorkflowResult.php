<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\ValueObject;

use Token27\NexusAI\Workflows\Enum\WorkflowStatus;

/**
 * Immutable result of a complete workflow execution.
 *
 * Aggregates the final state, all step results, transition records,
 * and timing information from a full run.
 */
final readonly class WorkflowResult
{
    /**
     * @param WorkflowState $state Final workflow state.
     * @param array<string, mixed> $output Final context data.
     * @param array<StepResult> $steps All step results in execution order.
     * @param array<TransitionRecord> $transitions All transitions that occurred.
     * @param float $elapsedMs Total elapsed milliseconds.
     */
    public function __construct(
        public WorkflowState $state,
        public array $output = [],
        public array $steps = [],
        public array $transitions = [],
        public float $elapsedMs = 0.0,
    ) {
    }

    /**
     * Returns the total number of steps executed.
     */
    public function totalSteps(): int
    {
        return count($this->steps);
    }

    /**
     * Returns whether the workflow completed successfully.
     */
    public function isSuccess(): bool
    {
        return $this->state->status === WorkflowStatus::Completed;
    }

    /**
     * Returns whether the workflow failed.
     */
    public function isFailed(): bool
    {
        return $this->state->status === WorkflowStatus::Failed;
    }

    /**
     * Returns whether the workflow was suspended.
     */
    public function isSuspended(): bool
    {
        return $this->state->status === WorkflowStatus::Suspended;
    }

    /**
     * Returns the error message from the first failed step, or null.
     */
    public function getError(): ?string
    {
        foreach ($this->steps as $step) {
            if (!$step->success && $step->error !== null) {
                return $step->error;
            }
        }

        return null;
    }
}
