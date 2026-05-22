<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

/**
 * Emitted when a workflow is suspended (via WaitNode) awaiting external input.
 *
 * The signalKey identifies what input is expected for resumption.
 */
final readonly class WorkflowSuspended implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow that was suspended.
     * @param float $timestamp Microtime of the event.
     * @param string $signalKey Key expected in context to resume.
     * @param string $currentStep Name of the WaitNode where suspension occurred.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public string $signalKey,
        public string $currentStep,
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
