<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Executes a user-defined callable within the workflow.
 *
 * The callable receives the current WorkflowContext and must return
 * a new WorkflowContext (following the immutability pattern).
 *
 * This is the most generic node — any custom logic fits here.
 */
final class ActionNode extends AbstractNode
{
    /**
     * @param \Closure $action Callable receiving context and returning updated context.
     *                         Signature: function(WorkflowContextInterface): WorkflowContextInterface
     * @param string|null $description Human-readable description.
     */
    public function __construct(
        private readonly \Closure $action,
        ?string $description = null,
    ) {
        parent::__construct($description);
    }

    public function execute(WorkflowContextInterface $context): StepResult
    {
        $start = microtime(true);

        try {
            $newContext = ($this->action)($context);
            $elapsed = (microtime(true) - $start) * 1000;

            return StepResult::success(
                context: $newContext,
                elapsedMs: $elapsed,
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
        return NodeType::Action;
    }
}
