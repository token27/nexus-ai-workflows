<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

/**
 * Emitted when a workflow execution begins.
 *
 * Contains the initial context data used to start the workflow.
 */
final readonly class WorkflowStarted implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow being executed.
     * @param float $timestamp Microtime of the event.
     * @param array<string, mixed> $contextData The initial context data.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public array $contextData = [],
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
