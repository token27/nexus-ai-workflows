<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Thrown by TransitionEvaluator when no valid transition can be found
 * from the current node — either no transitions exist, or all guards fail.
 */
final class TransitionNotFoundException extends WorkflowException
{
    public function __construct(
        string $message = '',
        public readonly ?string $nodeName = null,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
