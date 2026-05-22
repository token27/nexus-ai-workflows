<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Thrown when a workflow node fails during execution.
 *
 * Contains the node name and type for debugging.
 */
final class StepExecutionException extends WorkflowException
{
    /**
     * @param string $message Error description.
     * @param string|null $nodeName Name of the node that failed.
     * @param string|null $nodeType Type of the node that failed (NodeType->value).
     * @param int $code Exception code.
     * @param \Throwable|null $previous Previous exception for chaining.
     */
    public function __construct(
        string $message = '',
        public readonly ?string $nodeName = null,
        public readonly ?string $nodeType = null,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
