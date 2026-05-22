<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

/**
 * Emitted when a workflow transition is fired.
 *
 * Records the source/destination nodes and the results of
 * guard evaluations for debugging and audit trails.
 */
final readonly class TransitionOccurred implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow being executed.
     * @param float $timestamp Microtime of the event.
     * @param string $from Source node name.
     * @param string $to Target node name.
     * @param array<string, bool> $guardResults Guard name => whether it passed.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public string $from,
        public string $to,
        public array $guardResults = [],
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
