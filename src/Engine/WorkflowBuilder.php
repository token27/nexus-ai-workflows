<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine;

use Token27\NexusAI\Contract\ToolInterface;
use Token27\NexusAI\Workflows\Contract\GuardInterface;
use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowInterface;
use Token27\NexusAI\Workflows\Exception\WorkflowException;
use Token27\NexusAI\Workflows\Node\ActionNode;
use Token27\NexusAI\Workflows\Node\AINode;
use Token27\NexusAI\Workflows\Node\ConditionNode;
use Token27\NexusAI\Workflows\Node\LoopNode;
use Token27\NexusAI\Workflows\Node\ParallelNode;
use Token27\NexusAI\Workflows\Node\SubWorkflowNode;
use Token27\NexusAI\Workflows\Node\ToolNode;
use Token27\NexusAI\Workflows\Node\WaitNode;

/**
 * Fluent builder for constructing workflow definitions.
 *
 * Provides a declarative, chainable API for adding nodes and transitions
 * to a workflow graph. Call build() to produce an immutable Workflow instance.
 *
 * Usage:
 *   $workflow = WorkflowBuilder::named('my-workflow')
 *       ->addActionNode('step1', fn($ctx) => $ctx)
 *       ->addAINode('llm', 'openai', 'gpt-4o', 'Hello')
 *       ->addTransition('step1', 'llm')
 *       ->build();
 */
final class WorkflowBuilder
{
    /** @var array<string, NodeInterface> */
    private array $nodes = [];

    /** @var array<Transition> */
    private array $transitions = [];

    /** @var string|null The first node added (becomes entry node). */
    private ?string $firstNode = null;

    /**
     * @param string $name Unique workflow name.
     * @param string|null $description Human-readable description.
     */
    private function __construct(
        private string $name,
        private ?string $description = null,
    ) {
    }

    /**
     * Creates a new WorkflowBuilder with the given name.
     */
    public static function named(string $name, ?string $description = null): self
    {
        return new self($name, $description);
    }

    /**
     * Sets the workflow description.
     */
    public function withDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    // ── Add Node Methods ──────────────────────────────────────────────

    /**
     * Adds an ActionNode that executes a user-defined closure.
     *
     * @param \Closure $action Callable(context): context.
     */
    public function addActionNode(string $name, \Closure $action, ?string $description = null): self
    {
        $this->addNode($name, new ActionNode($action, $description));

        return $this;
    }

    /**
     * Adds an AINode that calls an LLM via nexus-ai.
     */
    public function addAINode(
        string $name,
        string $provider,
        string $model,
        string $prompt,
        ?string $systemPrompt = null,
        ?string $outputClass = null,
        ?float $temperature = null,
        ?int $maxTokens = null,
        string $outputKey = 'output',
        ?string $description = null,
    ): self {
        $this->addNode($name, new AINode(
            provider: $provider,
            model: $model,
            prompt: $prompt,
            systemPrompt: $systemPrompt,
            outputClass: $outputClass,
            temperature: $temperature,
            maxTokens: $maxTokens,
            outputKey: $outputKey,
            description: $description,
        ));

        return $this;
    }

    /**
     * Adds a ToolNode that executes a nexus-ai tool.
     */
    public function addToolNode(
        string $name,
        ToolInterface $tool,
        string $inputKey = 'tool_input',
        string $outputKey = 'tool_output',
        ?string $description = null,
    ): self {
        $this->addNode($name, new ToolNode($tool, $inputKey, $outputKey, $description));

        return $this;
    }

    /**
     * Adds a ConditionNode for branching logic.
     */
    public function addConditionNode(
        string $name,
        \Closure $condition,
        string $trueBranch,
        string $falseBranch,
        ?string $description = null,
    ): self {
        $this->addNode($name, new ConditionNode($condition, $trueBranch, $falseBranch, $description));

        return $this;
    }

    /**
     * Adds a LoopNode for iterative execution.
     */
    public function addLoopNode(
        string $name,
        \Closure $body,
        \Closure $exitCondition,
        int $maxIterations = 100,
        ?string $description = null,
    ): self {
        $this->addNode($name, new LoopNode($body, $exitCondition, $maxIterations, $description));

        return $this;
    }

    /**
     * Adds a ParallelNode that runs child nodes concurrently.
     *
     * @param array<string, NodeInterface> $children
     */
    public function addParallelNode(
        string $name,
        array $children,
        string $mergeStrategy = 'merge_all',
        ?string $description = null,
    ): self {
        $this->addNode($name, new ParallelNode($children, $mergeStrategy, $description));

        return $this;
    }

    /**
     * Adds a WaitNode for human-in-the-loop or external signals.
     */
    public function addWaitNode(
        string $name,
        string $signalKey = '_resume_signal',
        ?int $timeoutSeconds = null,
        ?string $description = null,
    ): self {
        $this->addNode($name, new WaitNode($signalKey, $timeoutSeconds, $description));

        return $this;
    }

    /**
     * Adds a SubWorkflowNode that invokes another workflow.
     */
    public function addSubWorkflowNode(
        string $name,
        WorkflowInterface $subWorkflow,
        string $inputMapping = '_sub_input',
        string $outputKey = '_sub_output',
        ?string $description = null,
    ): self {
        $this->addNode($name, new SubWorkflowNode($subWorkflow, $inputMapping, $outputKey, $description));

        return $this;
    }

    /**
     * Adds a pre-built node instance.
     */
    public function addNode(string $name, NodeInterface $node): self
    {
        if (isset($this->nodes[$name])) {
            throw new WorkflowException(
                "Duplicate node name '{$name}' in workflow '{$this->name}'.",
            );
        }

        $this->nodes[$name] = $node;

        if ($this->firstNode === null) {
            $this->firstNode = $name;
        }

        return $this;
    }

    // ── Transition Methods ────────────────────────────────────────────

    /**
     * Adds a transition between two nodes.
     *
     * @param string $from Source node name.
     * @param string $to Target node name.
     * @param array<GuardInterface> $guards Optional guards.
     * @param int $priority Lower = higher priority.
     */
    public function addTransition(
        string $from,
        string $to,
        array $guards = [],
        int $priority = 0,
    ): self {
        $this->transitions[] = new Transition($from, $to, $guards, $priority);

        return $this;
    }

    /**
     * Adds a guarded transition with a single guard.
     */
    public function addGuardedTransition(
        string $from,
        string $to,
        GuardInterface $guard,
        int $priority = 0,
    ): self {
        return $this->addTransition($from, $to, [$guard], $priority);
    }

    // ── Build ─────────────────────────────────────────────────────────

    /**
     * Validates and builds the immutable Workflow instance.
     *
     * @throws WorkflowException If the graph is invalid (no nodes, missing references, etc.).
     */
    public function build(): Workflow
    {
        $this->validate();

        return new Workflow(
            name: $this->name,
            description: $this->description,
            nodes: $this->nodes,
            transitions: $this->transitions,
            entryNode: $this->firstNode ?? throw new WorkflowException(
                "Cannot build workflow '{$this->name}': no nodes defined.",
            ),
        );
    }

    /**
     * Validates the workflow graph before building.
     *
     * Checks:
     * - At least one node exists
     * - All transition source/target nodes exist
     *
     * @throws WorkflowException If validation fails.
     */
    private function validate(): void
    {
        if ($this->nodes === []) {
            throw new WorkflowException(
                "Cannot build workflow '{$this->name}': no nodes defined.",
            );
        }

        foreach ($this->transitions as $transition) {
            $from = $transition->getFrom();
            $to = $transition->getTo();

            if (!isset($this->nodes[$from])) {
                throw new WorkflowException(
                    "Transition from '{$from}' to '{$to}' references unknown source node '{$from}'.",
                );
            }

            if (!isset($this->nodes[$to])) {
                throw new WorkflowException(
                    "Transition from '{$from}' to '{$to}' references unknown target node '{$to}'.",
                );
            }
        }
    }
}
