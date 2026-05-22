<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

/**
 * Emitted when a workflow fails with an unrecoverable error.
 *
 * Identifies the exact step where the failure occurred.
 */
final readonly class WorkflowFailed implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow that failed.
     * @param float $timestamp Microtime of the event.
     * @param string $error The error message.
     * @param string $failedStep Name of the step where failure occurred.
     * @param int $totalSteps Number of steps completed before failure.
     * @param float $elapsedMs Execution time until failure.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public string $error,
        public string $failedStep,
        public int $totalSteps,
        public float $elapsedMs,
    ) {
    }

    public function getWorkflowName(): string
    {
        return $this->workflowName;
    }

    public function getTimestamp(): float
    {
        return $this->timestamp;
    }
}
