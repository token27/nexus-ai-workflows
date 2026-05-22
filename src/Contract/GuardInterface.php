<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Contract;

/**
 * A predicate that evaluates whether a transition between nodes is allowed.
 *
 * Guards are evaluated by the TransitionEvaluator to determine which
 * transition path the workflow should follow. Guards are composable via
 * logical AND/OR through their factory methods.
 *
 * Each guard has a name for debugging and logging — when a transition is
 * blocked, the runner can report exactly which guard failed.
 *
 * @see \Token27\NexusAI\Workflows\Contract\TransitionInterface
 */
interface GuardInterface
{
    /**
     * Evaluates the guard against the current workflow context.
     *
     * @return bool True if the transition is allowed, false otherwise.
     */
    public function evaluate(WorkflowContextInterface $context): bool;

    /**
     * Returns the human-readable name of this guard for debugging.
     */
    public function getName(): string;
}
