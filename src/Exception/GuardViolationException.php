<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Thrown when a transition is blocked by its guards.
 *
 * Used when code attempts to force a transition that hasn't met
 * its guard conditions, or when the TransitionEvaluator needs to
 * report which guard specifically blocked a transition.
 */
final class GuardViolationException extends WorkflowException
{
    public function __construct(
        string $message = '',
        public readonly ?string $guardName = null,
        public readonly ?string $transition = null,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
