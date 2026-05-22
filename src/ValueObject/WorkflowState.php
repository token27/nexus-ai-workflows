<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\ValueObject;

use Token27\NexusAI\Workflows\Enum\WorkflowStatus;

/**
 * Immutable snapshot of the current workflow execution state.
 *
 * Tracks the current node, step count, timing, and status.
 * Used by WorkflowResult and WorkflowSnapshot for state reporting.
 */
final readonly class WorkflowState
{
    /**
     * @param WorkflowStatus $status Current lifecycle status.
     * @param string $currentNode Name of the currently executing node.
     * @param int $stepCount Number of steps executed so far.
     * @param float $startedAt Microtime when execution started.
     * @param float|null $completedAt Microtime when execution completed (null if still running).
     * @param array<string, mixed> $metadata Arbitrary state metadata.
     */
    public function __construct(
        public WorkflowStatus $status,
        public string $currentNode,
        public int $stepCount = 0,
        public float $startedAt = 0.0,
        public ?float $completedAt = null,
        public array $metadata = [],
    ) {
    }

    /**
     * Creates an initial state before any execution.
     */
    public static function initial(string $entryNode): self
    {
        return new self(
            status: WorkflowStatus::Pending,
            currentNode: $entryNode,
            startedAt: microtime(true),
        );
    }

    /**
     * Creates a progressing state — the runner moves to the next node.
     */
    public function progressing(string $nextNode): self
    {
        return new self(
            status: WorkflowStatus::Running,
            currentNode: $nextNode,
            stepCount: $this->stepCount + 1,
            startedAt: $this->startedAt,
            metadata: $this->metadata,
        );
    }

    /**
     * Creates a suspended state (WaitNode triggered).
     */
    public function suspended(): self
    {
        return new self(
            status: WorkflowStatus::Suspended,
            currentNode: $this->currentNode,
            stepCount: $this->stepCount,
            startedAt: $this->startedAt,
            metadata: $this->metadata,
        );
    }

    /**
     * Creates a completed state with the current microtime.
     */
    public function completed(): self
    {
        return new self(
            status: WorkflowStatus::Completed,
            currentNode: $this->currentNode,
            stepCount: $this->stepCount,
            startedAt: $this->startedAt,
            completedAt: microtime(true),
            metadata: $this->metadata,
        );
    }

    /**
     * Creates a failed state preserving the error context.
     */
    public function failed(): self
    {
        return new self(
            status: WorkflowStatus::Failed,
            currentNode: $this->currentNode,
            stepCount: $this->stepCount,
            startedAt: $this->startedAt,
            completedAt: microtime(true),
            metadata: $this->metadata,
        );
    }

    /**
     * Returns elapsed time in milliseconds since execution started.
     */
    public function elapsedMs(): float
    {
        $end = $this->completedAt ?? microtime(true);

        return ($end - $this->startedAt) * 1000;
    }

    /**
     * Returns whether the workflow is in a terminal state.
     */
    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }
}
