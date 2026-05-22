<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Contract;

use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Contract for an executable node within a workflow.
 *
 * Nodes are stateless: they receive a WorkflowContext and return a StepResult.
 * The context is immutable — nodes MUST NOT mutate shared state.
 */
interface NodeInterface
{
    /**
     * Executes this node with the given context.
     *
     * @param WorkflowContextInterface $context The current workflow context.
     * @return StepResult The result of this step execution.
     *
     * @throws \Token27\NexusAI\Workflows\Exception\StepExecutionException On execution failure.
     */
    public function execute(WorkflowContextInterface $context): StepResult;

    /**
     * Returns the type of this node.
     */
    public function getType(): NodeType;

    /**
     * Returns the human-readable name/description of this node.
     */
    public function getDescription(): ?string;
}
