<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Runner;

use Token27\NexusAI\Driver\DriverRegistry;
use Token27\NexusAI\Observability\EventBus;
use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowRunnerInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowRunnerMiddlewareInterface;
use Token27\NexusAI\Workflows\Engine\TransitionEvaluator;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Enum\TransitionMode;
use Token27\NexusAI\Workflows\Enum\WorkflowStatus;
use Token27\NexusAI\Workflows\Exception\WorkflowException;
use Token27\NexusAI\Workflows\Observability\Event\StepCompleted;
use Token27\NexusAI\Workflows\Observability\Event\StepFailed;
use Token27\NexusAI\Workflows\Observability\Event\StepStarted;
use Token27\NexusAI\Workflows\Observability\Event\TransitionOccurred;
use Token27\NexusAI\Workflows\Observability\Event\WorkflowCompleted;
use Token27\NexusAI\Workflows\Observability\Event\WorkflowFailed;
use Token27\NexusAI\Workflows\Observability\Event\WorkflowResumed;
use Token27\NexusAI\Workflows\Observability\Event\WorkflowStarted;
use Token27\NexusAI\Workflows\Observability\Event\WorkflowSuspended;
use Token27\NexusAI\Workflows\ValueObject\StepResult;
use Token27\NexusAI\Workflows\ValueObject\TransitionRecord;
use Token27\NexusAI\Workflows\ValueObject\WorkflowResult;
use Token27\NexusAI\Workflows\ValueObject\WorkflowState;

/**
 * The central execution engine for workflows.
 *
 * Takes a WorkflowInterface (the graph definition) and executes nodes
 * following transitions until a terminal state is reached. Supports:
 * - Onion middleware pipeline for cross-cutting concerns
 * - EventBus integration for observability (optional)
 * - Driver injection for AI/Tool nodes
 * - Resume of suspended workflows
 */
class WorkflowRunner implements WorkflowRunnerInterface
{
    /** @var array<WorkflowRunnerMiddlewareInterface> */
    private array $middlewares = [];

    /**
     * @param DriverRegistry $driverRegistry nexus-ai driver registry for AINode/ToolNode resolution.
     * @param TransitionEvaluator|null $evaluator Transition evaluator (default: new TransitionEvaluator()).
     * @param EventBus|null $eventBus Optional EventBus for observability events.
     */
    public function __construct(
        protected readonly DriverRegistry $driverRegistry,
        protected readonly ?TransitionEvaluator $evaluator = null,
        protected readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * Adds a middleware to the pipeline.
     */
    public function withMiddleware(WorkflowRunnerMiddlewareInterface $middleware): static
    {
        $this->middlewares[] = $middleware;

        return $this;
    }

    public function run(WorkflowInterface $workflow, WorkflowContextInterface $context): WorkflowResult
    {
        return $this->runFromNode($workflow, $context, $workflow->getEntryNode());
    }

    public function resume(
        WorkflowInterface $workflow,
        WorkflowContextInterface $context,
        array $resumeData = [],
    ): WorkflowResult {
        // Merge resume data into context.
        $context = $context->merge($resumeData);

        $startNode = $workflow->getEntryNode();
        if ($context->has('_workflow_suspended_node')) {
            $suspendedNode = $context->get('_workflow_suspended_node');

            if (!is_string($suspendedNode) || !$workflow->hasNode($suspendedNode)) {
                throw new WorkflowException(
                    "Cannot resume workflow '{$workflow->getName()}': invalid suspended node.",
                );
            }

            $startNode = $suspendedNode;
            $context = $context
                ->without('_workflow_suspended_node')
                ->without('_workflow_resume_signal')
                ->without('_workflow_suspended_at');
        }

        // Emit WorkflowResumed.
        $this->eventBus?->emit('workflow.resumed', $this, new WorkflowResumed(
            workflowName: $workflow->getName(),
            timestamp: microtime(true),
            resumeData: $resumeData,
        ));

        return $this->runFromNode($workflow, $context, $startNode);
    }

    /**
     * Executes a workflow from the given node through to a terminal state.
     */
    protected function runFromNode(
        WorkflowInterface $workflow,
        WorkflowContextInterface $context,
        string $startNode,
    ): WorkflowResult {
        $state = WorkflowState::initial($workflow->getEntryNode());
        $steps = [];
        $transitions = [];
        $evaluator = $this->evaluator ?? new TransitionEvaluator();

        if (!$workflow->hasNode($startNode)) {
            throw new WorkflowException(
                "Cannot run workflow '{$workflow->getName()}': start node '{$startNode}' does not exist.",
            );
        }

        if ($startNode !== $workflow->getEntryNode()) {
            $state = $state->progressing($startNode);
        }

        // Inject dependencies into context
        $context = $this->injectDependencies($workflow, $context);

        // Emit WorkflowStarted
        $this->eventBus?->emit('workflow.started', $this, new WorkflowStarted(
            workflowName: $workflow->getName(),
            timestamp: $state->startedAt,
            contextData: $context->all(),
        ));

        $currentNodeName = $startNode;

        while (true) {
            $node = $workflow->getNode($currentNodeName);

            if ($state->currentNode !== $currentNodeName || $state->status !== WorkflowStatus::Running) {
                $state = $state->progressing($currentNodeName);
            }

            // Emit StepStarted BEFORE execution
            $this->eventBus?->emit('workflow.step_started', $this, new StepStarted(
                workflowName: $workflow->getName(),
                timestamp: microtime(true),
                nodeName: $currentNodeName,
                nodeType: $node->getType(),
            ));

            // Build the middleware chain
            $chain = $this->buildChain($workflow);

            // Execute the step through middleware
            try {
                $stepResult = $chain($context, $node);
            } catch (\Throwable $e) {
                $stepResult = StepResult::failure(
                    context: $context,
                    error: $e->getMessage(),
                );
            }

            $steps[] = $stepResult;

            if (!$stepResult->success) {
                $state = $state->failed();

                // Emit StepFailed
                $this->eventBus?->emit('workflow.step_failed', $this, new StepFailed(
                    workflowName: $workflow->getName(),
                    timestamp: microtime(true),
                    nodeName: $currentNodeName,
                    nodeType: $node->getType(),
                    error: $stepResult->error ?? 'Unknown error',
                    elapsedMs: $stepResult->elapsedMs,
                ));

                // Emit WorkflowFailed
                $this->eventBus?->emit('workflow.failed', $this, new WorkflowFailed(
                    workflowName: $workflow->getName(),
                    timestamp: microtime(true),
                    error: $stepResult->error ?? 'Unknown error',
                    failedStep: $currentNodeName,
                    totalSteps: count($steps),
                    elapsedMs: $state->elapsedMs(),
                ));

                return new WorkflowResult(
                    state: $state,
                    output: $stepResult->context->all(),
                    steps: $steps,
                    transitions: $transitions,
                    elapsedMs: $state->elapsedMs(),
                );
            }

            $context = $stepResult->context;

            // Check for suspension (WaitNode)
            if (($stepResult->metadata['_suspend'] ?? false) === true) {
                $state = $state->suspended();
                $context = $context
                    ->with('_workflow_suspended_node', $currentNodeName)
                    ->with('_workflow_resume_signal', $stepResult->metadata['signalKey'] ?? '_resume_signal')
                    ->with('_workflow_suspended_at', microtime(true));

                // Emit WorkflowSuspended
                $this->eventBus?->emit('workflow.suspended', $this, new WorkflowSuspended(
                    workflowName: $workflow->getName(),
                    timestamp: microtime(true),
                    signalKey: $stepResult->metadata['signalKey'] ?? '_resume_signal',
                    currentStep: $currentNodeName,
                ));

                return new WorkflowResult(
                    state: $state,
                    output: $context->all(),
                    steps: $steps,
                    transitions: $transitions,
                    elapsedMs: $state->elapsedMs(),
                );
            }

            // Emit StepCompleted
            $this->eventBus?->emit('workflow.step_completed', $this, new StepCompleted(
                workflowName: $workflow->getName(),
                timestamp: microtime(true),
                nodeName: $currentNodeName,
                nodeType: $node->getType(),
                elapsedMs: $stepResult->elapsedMs,
                outputData: $context->all(),
            ));

            // Evaluate next transition
            $availableTransitions = $workflow->getTransitionsFrom($currentNodeName);

            if ($availableTransitions === []) {
                // No transitions defined from this node → workflow completed
                $state = $state->completed();

                // Emit WorkflowCompleted
                $this->eventBus?->emit('workflow.completed', $this, new WorkflowCompleted(
                    workflowName: $workflow->getName(),
                    timestamp: microtime(true),
                    totalSteps: count($steps),
                    elapsedMs: $state->elapsedMs(),
                    output: $context->all(),
                ));

                return new WorkflowResult(
                    state: $state,
                    output: $context->all(),
                    steps: $steps,
                    transitions: $transitions,
                    elapsedMs: $state->elapsedMs(),
                );
            }

            try {
                $nextTransition = $evaluator->evaluate($availableTransitions, $context, TransitionMode::Priority);
            } catch (\Throwable $e) {
                // No valid transition — workflow completed naturally
                $state = $state->completed();

                // Emit WorkflowCompleted
                $this->eventBus?->emit('workflow.completed', $this, new WorkflowCompleted(
                    workflowName: $workflow->getName(),
                    timestamp: microtime(true),
                    totalSteps: count($steps),
                    elapsedMs: $state->elapsedMs(),
                    output: $context->all(),
                ));

                return new WorkflowResult(
                    state: $state,
                    output: $context->all(),
                    steps: $steps,
                    transitions: $transitions,
                    elapsedMs: $state->elapsedMs(),
                );
            }

            // Record the transition
            $guardResults = $evaluator->evaluateGuardResults($availableTransitions, $context);
            $transitions[] = TransitionRecord::occurred(
                from: $nextTransition->getFrom(),
                to: $nextTransition->getTo(),
                guardResults: $guardResults["{$nextTransition->getFrom()}->{$nextTransition->getTo()}"] ?? [],
            );

            // Emit TransitionOccurred
            $this->eventBus?->emit('workflow.transition_occurred', $this, new TransitionOccurred(
                workflowName: $workflow->getName(),
                timestamp: microtime(true),
                from: $nextTransition->getFrom(),
                to: $nextTransition->getTo(),
                guardResults: $transitions[array_key_last($transitions)]->guardResults,
            ));

            $currentNodeName = $nextTransition->getTo();
        }
    }

    /**
     * Builds the onion middleware chain for step execution.
     *
     * @return callable(WorkflowContextInterface, NodeInterface): StepResult
     */
    protected function buildChain(WorkflowInterface $workflow): callable
    {
        // The final handler: execute the node directly
        $core = function (WorkflowContextInterface $context, NodeInterface $node): StepResult {
            return $node->execute($context);
        };

        // Wrap in middleware layers (innermost first)
        foreach (array_reverse($this->middlewares) as $middleware) {
            $core = function (WorkflowContextInterface $context, NodeInterface $node) use ($middleware, $core): StepResult {
                return $middleware->processStep($context, $node, $core);
            };
        }

        return $core;
    }

    /**
     * Injects runner dependencies into the context for node access.
     *
     * This allows AINode to resolve drivers and SubWorkflowNode to invoke nested runners.
     */
    protected function injectDependencies(
        WorkflowInterface $workflow,
        WorkflowContextInterface $context,
    ): WorkflowContextInterface {
        if (!$context instanceof WorkflowContext) {
            $context = WorkflowContext::from($context->all());
        }

        $context = $context
            ->with('_driver_registry', $this->driverRegistry)
            ->with('_runner', $this);

        return $context;
    }
}
