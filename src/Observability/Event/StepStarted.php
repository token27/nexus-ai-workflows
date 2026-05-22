<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

use Token27\NexusAI\Workflows\Enum\NodeType;

/**
 * Emitted before a workflow node begins execution.
 *
 * Marks the start of a step — paired with StepCompleted or StepFailed
 * to measure exact execution time and trace the workflow lifecycle.
 */
final readonly class StepStarted implements WorkflowEventInterface
{
    /**
     * @param string $workflowName The workflow being executed.
     * @param float $timestamp Microtime of the event.
     * @param string $nodeName Name of the node about to execute.
     * @param NodeType $nodeType Type of the node.
     */
    public function __construct(
        public string $workflowName,
        public float $timestamp,
        public string $nodeName,
        public NodeType $nodeType,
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
