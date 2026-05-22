<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Iterates a callable body until an exit condition is met or max iterations reached.
 *
 * Each iteration calls $body($context) which returns a new context.
 * After each iteration, $exitCondition($context) is evaluated.
 * If it returns true, the loop exits.
 */
final class LoopNode extends AbstractNode
{
    /**
     * @param \Closure $body Callable(context): context — executed each iteration.
     * @param \Closure $exitCondition Callable(context): bool — true means exit the loop.
     * @param int $maxIterations Safety limit to prevent infinite loops.
     * @param string|null $description Human-readable description.
     */
    public function __construct(
        private readonly \Closure $body,
        private readonly \Closure $exitCondition,
        private readonly int $maxIterations = 100,
        ?string $description = null,
    ) {
        parent::__construct($description);
    }

    public function execute(WorkflowContextInterface $context): StepResult
    {
        $start = microtime(true);

        try {
            for ($i = 0; $i < $this->maxIterations; $i++) {
                $context = ($this->body)($context);

                if (($this->exitCondition)($context)) {
                    break;
                }
            }

            $reachedMax = $i >= $this->maxIterations;
            $elapsed = (microtime(true) - $start) * 1000;

            return StepResult::success(
                context: $context->with('_loop_iterations', $i),
                elapsedMs: $elapsed,
                metadata: [
                    'iterations' => $i,
                    'maxIterations' => $this->maxIterations,
                    'reachedMax' => $reachedMax,
                ],
            );
        } catch (\Throwable $e) {
            $elapsed = (microtime(true) - $start) * 1000;

            return StepResult::failure(
                context: $context,
                error: $e->getMessage(),
                elapsedMs: $elapsed,
            );
        }
    }

    public function getType(): NodeType
    {
        return NodeType::Loop;
    }
}
