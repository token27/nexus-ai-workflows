<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Base abstract class for all workflow nodes.
 *
 * Provides common storage for name and description. Each concrete node
 * implements execute() and getType() according to its semantics.
 *
 * Nodes are stateless — they receive a context, compute, and return a StepResult.
 * The context is immutable; nodes MUST NOT mutate shared state.
 */
abstract class AbstractNode implements NodeInterface
{
    /**
     * @param string|null $description Human-readable description of this node's purpose.
     */
    public function __construct(
        protected readonly ?string $description = null,
    ) {
    }

    /**
     * Executes this node with the given context.
     *
     * @param WorkflowContextInterface $context The current workflow context.
     * @return StepResult The result of this step execution.
     */
    abstract public function execute(WorkflowContextInterface $context): StepResult;

    /**
     * Returns the type of this node.
     */
    abstract public function getType(): NodeType;

    /**
     * Returns the human-readable description of this node.
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }
}
