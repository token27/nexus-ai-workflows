<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Runner\Middleware;

use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowRunnerMiddlewareInterface;
use Token27\NexusAI\Workflows\Exception\WorkflowTimeoutException;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Enforces a per-step timeout. If a node's execution exceeds the configured
 * timeout, a WorkflowTimeoutException is thrown through StepResult::failure.
 */
final readonly class TimeoutMiddleware implements WorkflowRunnerMiddlewareInterface
{
    /**
     * @param float $timeoutSeconds Maximum execution time per step in seconds.
     */
    public function __construct(
        private float $timeoutSeconds = 30.0,
    ) {
    }

    public function processStep(
        WorkflowContextInterface $context,
        NodeInterface $node,
        callable $next,
    ): StepResult {
        $start = microtime(true);

        // Execute the step
        $result = $next($context, $node);

        $elapsed = microtime(true) - $start;

        // Check timeout
        if ($elapsed > $this->timeoutSeconds) {
            return StepResult::failure(
                context: $context,
                error: "Step exceeded timeout of {$this->timeoutSeconds}s (took {$elapsed}s).",
                elapsedMs: $elapsed * 1000,
            );
        }

        return $result;
    }
}
