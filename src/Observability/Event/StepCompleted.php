<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

use Token27\NexusAI\Workflows\Enum\NodeType;

/**
 * Emitted after a workflow node completes successfully.
 *
 * Includes timing information and the output data produced by the node.
 */
final readonly class StepCompleted implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow being executed.
     * @param float $timestamp Microtime of the event.
     * @param string $nodeName Name of the node that completed.
     * @param NodeType $nodeType Type of the node.
     * @param float $elapsedMs Milliseconds the step took.
     * @param array<string, mixed> $outputData Data produced by the step.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public string $nodeName,
        public NodeType $nodeType,
        public float $elapsedMs,
        public array $outputData = [],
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
