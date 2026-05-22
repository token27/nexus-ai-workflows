<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Thrown by TimeoutMiddleware when a step exceeds the configured timeout.
 */
final class WorkflowTimeoutException extends WorkflowException
{
    public function __construct(
        string $message = '',
        public readonly ?float $timeoutSeconds = null,
        public readonly ?float $elapsedSeconds = null,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
