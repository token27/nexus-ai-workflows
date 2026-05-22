<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Runner\Middleware;

use Psr\Log\LoggerInterface;
use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowRunnerMiddlewareInterface;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Logs step execution details via PSR-3.
 *
 * Logs the node type, elapsed time, and success/failure status
 * at INFO level (success) or ERROR level (failure).
 */
final readonly class LoggingMiddleware implements WorkflowRunnerMiddlewareInterface
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function processStep(
        WorkflowContextInterface $context,
        NodeInterface $node,
        callable $next,
    ): StepResult {
        $result = $next($context, $node);

        $message = sprintf(
            'Workflow step [%s] type=%s elapsed=%.2fms',
            $result->success ? 'OK' : 'FAIL',
            $node->getType()->value,
            $result->elapsedMs,
        );

        if ($result->success) {
            $this->logger->info($message, [
                'nodeType' => $node->getType()->value,
                'elapsedMs' => $result->elapsedMs,
                'metadata' => $result->metadata,
            ]);
        } else {
            $this->logger->error($message, [
                'nodeType' => $node->getType()->value,
                'elapsedMs' => $result->elapsedMs,
                'error' => $result->error,
            ]);
        }

        return $result;
    }
}
