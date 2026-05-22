<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

/**
 * Emitted when a previously suspended workflow is resumed.
 *
 * Contains the data that was injected to trigger resumption.
 */
final readonly class WorkflowResumed implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow being resumed.
     * @param float $timestamp Microtime of the event.
     * @param array<string, mixed> $resumeData Data injected on resume.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public array $resumeData = [],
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
