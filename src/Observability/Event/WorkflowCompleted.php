<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

/**
 * Emitted when a workflow completes all steps successfully.
 *
 * Contains the total step count, timing, and final output data.
 */
final readonly class WorkflowCompleted implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow that completed.
     * @param float $timestamp Microtime of the event.
     * @param int $totalSteps Number of steps executed.
     * @param float $elapsedMs Total execution time in milliseconds.
     * @param array<string, mixed> $output Final context data.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public int $totalSteps,
        public float $elapsedMs,
        public array $output = [],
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
