<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Fiber;
use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Executes multiple child nodes in parallel using PHP Fibers.
 *
 * Each child node runs in its own Fiber with a copy of the context.
 * Results are merged according to the merge strategy:
 * - 'merge_all': Combines all successful outputs into the context.
 * - 'first_success': Takes the first child that completes successfully.
 *
 * Note: Fibers are cooperative. True parallelism requires async I/O,
 * which is outside the scope of v1.0.
 */
final class ParallelNode extends AbstractNode
{
    /**
     * @param array<string, NodeInterface> $children Named child nodes to execute in parallel.
     * @param string $mergeStrategy 'merge_all' | 'first_success'.
     * @param string|null $description Human-readable description.
     */
    public function __construct(
        private readonly array $children,
        private readonly string $mergeStrategy = 'merge_all',
        ?string $description = null,
    ) {
        parent::__construct($description);
    }

    public function execute(WorkflowContextInterface $context): StepResult
    {
        $start = microtime(true);

        try {
            if ($this->children === []) {
                return StepResult::success(context: $context);
            }

            $results = [];
            $fibers = [];

            // Start a Fiber for each child node
            foreach ($this->children as $name => $node) {
                // Each Fiber gets its own copy of the context (immutability ensures this)
                $fibers[$name] = new Fiber(function () use ($node, $context): StepResult {
                    return $node->execute($context);
                });
                $fibers[$name]->start();
            }

            // Wait for all Fibers to complete (cooperative scheduling)
            foreach ($fibers as $name => $fiber) {
                while (!$fiber->isTerminated()) {
                    // In cooperative multitasking, we'd yield here.
                    // For now, Fibers run synchronously since there's no event loop.
                    // This still works — each Fiber runs to completion in order.
                    if ($fiber->isSuspended()) {
                        $fiber->resume();
                    }
                }
                $results[$name] = $fiber->getReturn();
            }

            if ($this->mergeStrategy === 'first_success') {
                // Return the first successful result
                foreach ($results as $name => $result) {
                    if ($result->success) {
                        $elapsed = (microtime(true) - $start) * 1000;

                        return StepResult::success(
                            context: $result->context,
                            elapsedMs: $elapsed,
                            metadata: ['firstSuccess' => $name],
                        );
                    }
                }

                // No child succeeded
                $elapsed = (microtime(true) - $start) * 1000;

                return StepResult::failure(
                    context: $context,
                    error: 'ParallelNode: no child succeeded with first_success strategy.',
                    elapsedMs: $elapsed,
                );
            }

            // merge_all: combine all results
            $mergedContext = $context;
            $allSuccess = true;
            $firstError = null;

            foreach ($results as $name => $result) {
                if ($result->success) {
                    $mergedContext = $mergedContext->merge($result->context->all());
                } else {
                    $allSuccess = false;
                    if ($firstError === null) {
                        $firstError = $result->error;
                    }
                }
            }

            $elapsed = (microtime(true) - $start) * 1000;

            if (!$allSuccess) {
                return StepResult::failure(
                    context: $mergedContext,
                    error: $firstError ?? 'ParallelNode: one or more children failed.',
                    elapsedMs: $elapsed,
                );
            }

            return StepResult::success(
                context: $mergedContext,
                elapsedMs: $elapsed,
                metadata: ['childCount' => count($this->children)],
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
        return NodeType::Parallel;
    }
}
