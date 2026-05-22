<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Runner\Middleware;

use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowRunnerMiddlewareInterface;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Retries a failed step up to a configurable number of times.
 *
 * If the step fails (StepResult::$success === false), the middleware
 * re-executes it up to $maxAttempts times. Uses a simple linear delay
 * between retries.
 */
final readonly class RetryMiddleware implements WorkflowRunnerMiddlewareInterface
{
    /**
     * @param int $maxAttempts Maximum number of attempts (including the first).
     * @param float $delaySeconds Delay between retries in seconds.
     */
    public function __construct(
        private int $maxAttempts = 3,
        private float $delaySeconds = 0.5,
    ) {
        if ($this->maxAttempts < 1) {
            throw new \InvalidArgumentException('RetryMiddleware requires at least one attempt.');
        }
    }

    public function processStep(
        WorkflowContextInterface $context,
        NodeInterface $node,
        callable $next,
    ): StepResult {
        $lastResult = null;

        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            $result = $next($context, $node);

            if ($result->success) {
                if ($attempt > 1) {
                    $result = StepResult::success(
                        context: $result->context,
                        elapsedMs: $result->elapsedMs,
                        metadata: array_merge($result->metadata, [
                            'retry_attempts' => $attempt,
                        ]),
                    );
                }

                return $result;
            }

            $lastResult = $result;

            // Don't delay after the last attempt
            if ($attempt < $this->maxAttempts && $this->delaySeconds > 0) {
                usleep((int) ($this->delaySeconds * 1_000_000));
            }
        }

        // All attempts exhausted — return the last failure with retry metadata
        return StepResult::failure(
            context: $lastResult->context,
            error: $lastResult->error ?? 'Step failed after all retry attempts.',
            elapsedMs: $lastResult->elapsedMs,
            metadata: array_merge($lastResult->metadata, [
                'retry_attempts' => $this->maxAttempts,
                'retry_exhausted' => true,
            ]),
        );
    }
}
