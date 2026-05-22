<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\ValueObject;

/**
 * Serializable snapshot of a workflow execution for persistence.
 *
 * Used by WorkflowStoreInterface to save/restore workflow state.
 * Must be serializable with serialize()/unserialize() or json_encode().
 */
final readonly class WorkflowSnapshot
{
    /**
     * @param string $workflowName The workflow definition name.
     * @param WorkflowState $state The workflow state at time of snapshot.
     * @param array<string, mixed> $contextData The workflow context data.
     * @param array<StepResult> $completedSteps Steps already completed.
     * @param array<TransitionRecord> $transitions Transitions already occurred.
     * @param float $createdAt Microtime when snapshot was created.
     */
    public function __construct(
        public string $workflowName,
        public WorkflowState $state,
        public array $contextData = [],
        public array $completedSteps = [],
        public array $transitions = [],
        public float $createdAt = 0.0,
    ) {
    }

    /**
     * Converts the snapshot to an array for JSON serialization.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'workflowName' => $this->workflowName,
            'state' => [
                'status' => $this->state->status->value,
                'currentNode' => $this->state->currentNode,
                'stepCount' => $this->state->stepCount,
                'startedAt' => $this->state->startedAt,
                'completedAt' => $this->state->completedAt,
                'metadata' => $this->state->metadata,
            ],
            'contextData' => $this->contextData,
            'createdAt' => $this->createdAt,
        ];
    }
}
