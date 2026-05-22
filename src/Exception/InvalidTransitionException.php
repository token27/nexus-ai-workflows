<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Thrown when a transition references invalid or non-existent nodes.
 *
 * This can occur during WorkflowBuilder::build() validation when a
 * transition's source or destination node does not exist in the graph.
 */
final class InvalidTransitionException extends WorkflowException
{
    /**
     * Creates an exception for a transition referencing non-existent nodes.
     *
     * @param string $from Source node name.
     * @param string $to Destination node name.
     */
    public static function invalidReference(string $from, string $to): self
    {
        return new self("Invalid transition: node '{$from}' or '{$to}' does not exist in the workflow graph.");
    }

    /**
     * Creates an exception for a duplicate transition.
     *
     * @param string $from Source node name.
     * @param string $to Destination node name.
     */
    public static function duplicate(string $from, string $to): self
    {
        return new self("Duplicate transition from '{$from}' to '{$to}'.");
    }
}
