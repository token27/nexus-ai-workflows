<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Thrown when a guard rejects a transition.
 *
 * Contains the guard name and transition details for debugging.
 */
final class GuardRejectedException extends WorkflowException
{
    /**
     * @param string $guardName Name of the guard that rejected.
     * @param string $transitionFrom Source node name.
     * @param string $transitionTo Destination node name.
     */
    public function __construct(
        public readonly string $guardName,
        public readonly string $transitionFrom,
        public readonly string $transitionTo,
    ) {
        parent::__construct(
            "Guard '{$guardName}' rejected transition from '{$transitionFrom}' to '{$transitionTo}'.",
        );
    }
}
