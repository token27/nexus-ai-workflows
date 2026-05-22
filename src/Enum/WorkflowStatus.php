<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Enum;

/**
 * Represents the lifecycle status of a workflow execution.
 *
 * Used by WorkflowResult and WorkflowState to indicate whether the workflow
 * completed successfully, failed, was suspended, or is still running.
 */
enum WorkflowStatus: string
{
    /** Workflow has not started yet. */
    case Pending = 'pending';

    /** Workflow is currently executing. */
    case Running = 'running';

    /** Workflow completed all steps successfully. */
    case Completed = 'completed';

    /** Workflow encountered an unrecoverable error. */
    case Failed = 'failed';

    /** Workflow was suspended (e.g., by a WaitNode) awaiting external input. */
    case Suspended = 'suspended';

    /**
     * Returns true if this status represents a terminal state.
     *
     * Terminal states are Completed and Failed — no further transitions
     * can occur from these states.
     */
    public function isTerminal(): bool
    {
        return match ($this) {
            self::Completed, self::Failed => true,
            default => false,
        };
    }

    /**
     * Returns true if the workflow can be resumed from this status.
     *
     * Only Suspended workflows can be resumed. Failed workflows
     * require a full restart.
     */
    public function isResumable(): bool
    {
        return $this === self::Suspended;
    }
}
