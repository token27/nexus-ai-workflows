<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Contract;

use Token27\NexusAI\Workflows\ValueObject\WorkflowResult;

/**
 * Contract for executing workflows — the central engine of the package.
 *
 * Takes a WorkflowInterface (the graph definition) and a WorkflowContext
 * (the initial state), and walks the graph executing nodes until a terminal
 * state is reached or the workflow is suspended.
 */
interface WorkflowRunnerInterface
{
    /**
     * Executes a workflow from its entry node through to a terminal state.
     *
     * @param WorkflowInterface $workflow The workflow to execute.
     * @param WorkflowContextInterface $context The initial context.
     * @return WorkflowResult The result of the full execution.
     */
    public function run(WorkflowInterface $workflow, WorkflowContextInterface $context): WorkflowResult;

    /**
     * Resumes a previously suspended workflow.
     *
     * @param WorkflowInterface $workflow The workflow to resume.
     * @param WorkflowContextInterface $context The context at time of suspension.
     * @param array<string, mixed> $resumeData Data to merge into the context on resume.
     * @return WorkflowResult The result after resuming.
     */
    public function resume(
        WorkflowInterface $workflow,
        WorkflowContextInterface $context,
        array $resumeData = [],
    ): WorkflowResult;
}
