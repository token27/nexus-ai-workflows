<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Thrown when a workflow is not found in the WorkflowRegistry.
 *
 * Lists available workflow names in the error message to help debugging.
 */
final class WorkflowNotFoundException extends WorkflowException
{
    /**
     * Creates an exception with the missing name and available alternatives.
     *
     * @param string $name The workflow name that was not found.
     * @param array<string> $available Names of registered workflows.
     */
    public static function byName(string $name, array $available = []): self
    {
        $message = "Workflow '{$name}' not found in the registry.";

        if ($available !== []) {
            $message .= ' Available: ' . implode(', ', $available);
        }

        return new self($message);
    }
}
