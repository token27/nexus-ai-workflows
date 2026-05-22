<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowRunnerInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Invokes another workflow as a sub-routine.
 *
 * Extracts input data from the parent context, runs the sub-workflow
 * with a separate runner, and stores the output back in the parent context.
 *
 * The runner is injected by the WorkflowRunner via the context (key '_runner').
 */
final class SubWorkflowNode extends AbstractNode
{
    /**
     * @param WorkflowInterface $subWorkflow The workflow to invoke as a sub-routine.
     * @param string $inputMapping Key in the parent context containing input for the sub-workflow.
     * @param string $outputKey Key where the sub-workflow's output is stored.
     * @param string|null $description Human-readable description.
     */
    public function __construct(
        private readonly WorkflowInterface $subWorkflow,
        private readonly string $inputMapping = '_sub_input',
        private readonly string $outputKey = '_sub_output',
        ?string $description = null,
    ) {
        parent::__construct($description);
    }

    public function execute(WorkflowContextInterface $context): StepResult
    {
        $start = microtime(true);

        try {
            // Extract input for the sub-workflow
            $input = $context->get($this->inputMapping, []);

            if (!is_array($input)) {
                $input = [];
            }

            // Create a sub-context with the input data
            $subContext = $context::from($input);

            // Resolve the runner from the parent context
            $runner = $this->resolveRunner($context);

            // Execute the sub-workflow
            $result = $runner->run($this->subWorkflow, $subContext);

            if ($result->isSuccess()) {
                $newContext = $context->with($this->outputKey, $result->output);
                $elapsed = (microtime(true) - $start) * 1000;

                return StepResult::success(
                    context: $newContext,
                    elapsedMs: $elapsed,
                    metadata: [
                        'subWorkflow' => $this->subWorkflow->getName(),
                        'subSteps' => $result->totalSteps(),
                    ],
                );
            }

            $elapsed = (microtime(true) - $start) * 1000;

            return StepResult::failure(
                context: $context,
                error: $result->getError() ?? 'Sub-workflow failed.',
                elapsedMs: $elapsed,
                metadata: ['subWorkflow' => $this->subWorkflow->getName()],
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
        return NodeType::SubWorkflow;
    }

    /**
     * Resolves the WorkflowRunner from the context.
     *
     * The parent runner injects itself under the '_runner' key.
     *
     * @throws \RuntimeException If no runner is available.
     */
    private function resolveRunner(WorkflowContextInterface $context): WorkflowRunnerInterface
    {
        if ($context->has('_runner')) {
            $runner = $context->get('_runner');

            if ($runner instanceof WorkflowRunnerInterface) {
                return $runner;
            }
        }

        throw new \RuntimeException(
            'No WorkflowRunner available for SubWorkflowNode. '
            . 'The parent runner must inject itself into the context under the \'_runner\' key.',
        );
    }
}
