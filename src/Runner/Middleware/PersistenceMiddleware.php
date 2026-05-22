<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Runner\Middleware;

use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowRunnerMiddlewareInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowStoreInterface;
use Token27\NexusAI\Workflows\ValueObject\StepResult;
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;
use Token27\NexusAI\Workflows\ValueObject\WorkflowState;

/**
 * Automatically persists workflow state after each successful step.
 *
 * Creates a WorkflowSnapshot after every step and saves it via
 * the configured WorkflowStoreInterface. Enables workflow resume
 * after process restarts.
 *
 * Pattern mirrors nexus-ai's CacheMiddleware: persistence happens
 * post-execution, only for successful steps.
 */
final readonly class PersistenceMiddleware implements WorkflowRunnerMiddlewareInterface
{
    /**
     * @param WorkflowStoreInterface $store Storage backend.
     * @param string $workflowName Name of the workflow being executed.
     */
    public function __construct(
        private WorkflowStoreInterface $store,
        private string $workflowName,
    ) {
    }

    public function processStep(
        WorkflowContextInterface $context,
        NodeInterface $node,
        callable $next,
    ): StepResult {
        $result = $next($context, $node);

        // Only persist successful steps
        if ($result->success && !($result->metadata['_suspend'] ?? false)) {
            $state = new WorkflowState(
                status: \Token27\NexusAI\Workflows\Enum\WorkflowStatus::Running,
                currentNode: '',
                stepCount: 0,
                startedAt: microtime(true),
            );

            $snapshot = new WorkflowSnapshot(
                workflowName: $this->workflowName,
                state: $state,
                contextData: $result->context->all(),
                createdAt: microtime(true),
            );

            $this->store->save($snapshot);
        }

        return $result;
    }
}
