<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Contract;

use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Middleware contract for intercepting node execution within a workflow runner.
 *
 * Follows the onion pattern from nexus-ai's MiddlewareInterface but operates
 * at the workflow step level instead of the HTTP request level.
 *
 * Each middleware can:
 * - Execute logic before/after a step
 * - Short-circuit and skip the step
 * - Retry a failed step
 * - Modify the context or result
 */
interface WorkflowRunnerMiddlewareInterface
{
    /**
     * Processes a step execution through this middleware.
     *
     * @param WorkflowContextInterface $context The current workflow context.
     * @param NodeInterface $node The node being executed.
     * @param callable(WorkflowContextInterface, NodeInterface): StepResult $next The next middleware or final executor.
     * @return StepResult The result of executing the step.
     */
    public function processStep(
        WorkflowContextInterface $context,
        NodeInterface $node,
        callable $next,
    ): StepResult;
}
