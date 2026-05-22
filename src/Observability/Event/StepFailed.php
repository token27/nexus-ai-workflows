<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

use Token27\NexusAI\Workflows\Enum\NodeType;

/**
 * Emitted when a workflow node fails during execution.
 *
 * Includes the error message, timing, and node identification
 * for debugging and error tracking.
 */
final readonly class StepFailed implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow being executed.
     * @param float $timestamp Microtime of the event.
     * @param string $nodeName Name of the node that failed.
     * @param NodeType $nodeType Type of the node.
     * @param string $error Error message.
     * @param float $elapsedMs Milliseconds until failure.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public string $nodeName,
        public NodeType $nodeType,
        public string $error,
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
