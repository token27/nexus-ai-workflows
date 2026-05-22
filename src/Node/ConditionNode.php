<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Evaluates a boolean condition and sets the next node based on the result.
 *
 * Does NOT execute the target branch — it only stores the chosen node name
 * in the context under the key '_next_node'. The TransitionEvaluator reads
 * this key to resolve the correct transition when multiple transitions
 * originate from this node.
 */
final class ConditionNode extends AbstractNode
{
    /**
     * @param \Closure $condition Callable(context): bool — returns true for the true branch.
     * @param string $trueBranch Node name to transition to when condition is true.
     * @param string $falseBranch Node name to transition to when condition is false.
     * @param string|null $description Human-readable description.
     */
    public function __construct(
        private readonly \Closure $condition,
        private readonly string $trueBranch,
        private readonly string $falseBranch,
        ?string $description = null,
    ) {
        parent::__construct($description);
    }

    public function execute(WorkflowContextInterface $context): StepResult
    {
        $start = microtime(true);

        try {
            $result = ($this->condition)($context);
            $nextNode = $result ? $this->trueBranch : $this->falseBranch;
            $newContext = $context->with('_next_node', $nextNode);
            $elapsed = (microtime(true) - $start) * 1000;

            return StepResult::success(
                context: $newContext,
                elapsedMs: $elapsed,
                metadata: [
                    'branch' => $result ? 'true' : 'false',
                    'nextNode' => $nextNode,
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
        return NodeType::Condition;
    }
}
