<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Suspends the workflow and waits for an external signal.
 *
 * When first encountered, the node sets metadata['_suspend'] = true,
 * causing the runner to change the workflow status to Suspended.
 * The workflow can be resumed via WorkflowRunner::resume() with
 * resumeData that includes the expected signal key.
 */
final class WaitNode extends AbstractNode
{
    /**
     * @param string $signalKey Key expected in the context to indicate resumption.
     * @param int|null $timeoutSeconds Optional timeout. Not enforced at node level;
     *                                 the runner/TimeoutMiddleware handles this.
     * @param string|null $description Human-readable description.
     */
    public function __construct(
        private readonly string $signalKey = '_resume_signal',
        private readonly ?int $timeoutSeconds = null,
        ?string $description = null,
    ) {
        parent::__construct($description);
    }

    public function execute(WorkflowContextInterface $context): StepResult
    {
        // If the signal is already present in the context, we've been resumed
        if ($context->has($this->signalKey)) {
            return StepResult::success(
                context: $context,
                metadata: ['resumed' => true, 'signalKey' => $this->signalKey],
            );
        }

        // Signal not found — request suspension
        return StepResult::success(
            context: $context,
            metadata: [
                '_suspend' => true,
                'signalKey' => $this->signalKey,
                'timeoutSeconds' => $this->timeoutSeconds,
            ],
        );
    }

    public function getType(): NodeType
    {
        return NodeType::Wait;
    }
}
