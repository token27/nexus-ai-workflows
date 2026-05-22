# Node Types

All nodes implement `NodeInterface` and transform context immutably: `execute(context) -> StepResult`.

## ActionNode

Executes a user-defined closure. The most flexible node type.

```php
use Token27\NexusAI\Workflows\Node\ActionNode;

$node = new ActionNode(
    action: fn ($ctx) => $ctx->with('result', computeValue()),
    description: 'Compute and store result',
);
```

Use for data transformation, API calls, business logic, and I/O operations.

## AINode

Calls an LLM via NexusAI. Supports text and structured output.

```php
use Token27\NexusAI\Workflows\Node\AINode;

$node = new AINode(
    provider: 'openai',
    model: 'gpt-4o',
    prompt: 'Analyze: {{_input}}',
    systemPrompt: 'You are an analyst.',
    outputKey: 'analysis',
);
```

Template variables use `{{key}}` placeholders and are resolved from the workflow context.

Structured output:

```php
$node = new AINode(
    provider: 'openai',
    model: 'gpt-4o',
    prompt: 'Extract entities from: {{text}}',
    outputClass: EntityList::class,
    outputKey: 'entities',
);
```

## ToolNode

Executes a NexusAI `ToolInterface` with input from context.

```php
use Token27\NexusAI\Workflows\Node\ToolNode;

$node = new ToolNode(
    tool: $calculatorTool,
    inputKey: 'expression',
    outputKey: 'result',
);
```

## ConditionNode

Branches the workflow based on a boolean closure.

```php
use Token27\NexusAI\Workflows\Node\ConditionNode;

$node = new ConditionNode(
    condition: fn ($ctx) => $ctx->get('score') >= 80,
    trueBranch: 'approve',
    falseBranch: 'reject',
);
```

ConditionNode writes `_next_node` to context. The `TransitionEvaluator` uses it to choose the matching transition.

## LoopNode

Repeats a body closure until an exit condition is met.

```php
use Token27\NexusAI\Workflows\Node\LoopNode;

$node = new LoopNode(
    body: fn ($ctx) => $ctx->with('count', $ctx->get('count', 0) + 1),
    exitCondition: fn ($ctx) => $ctx->get('count', 0) >= 10,
    maxIterations: 100,
);
```

Parameters:

- `$body` receives `(context)` and must return a new context
- `$exitCondition` receives `(context)` and returns `true` to exit
- `$maxIterations` is a safety limit to prevent infinite loops

## ParallelNode

Runs multiple child nodes concurrently using PHP Fibers.

```php
use Token27\NexusAI\Workflows\Node\ParallelNode;

$node = new ParallelNode(
    children: [
        'research' => new AINode(...),
        'cleanup' => new ActionNode(...),
    ],
    mergeStrategy: 'merge_all',
);
```

## WaitNode

Suspends the workflow until a signal is received. Enables human-in-the-loop and external-task patterns.

```php
use Token27\NexusAI\Workflows\Node\WaitNode;

$node = new WaitNode(
    signalKey: '_approval',
    timeoutSeconds: 3600,
);
```

Resume later with:

```php
$context = WorkflowContext::from($savedOutput);
$result = $runner->resume($workflow, $context, ['_approval' => 'approved']);
```

On suspend, `WorkflowRunner` writes these keys to the output context:

- `_workflow_suspended_node`
- `_workflow_resume_signal`
- `_workflow_suspended_at`

On resume, execution continues from the suspended `WaitNode` and nodes before it are not run again.

## SubWorkflowNode

Invokes another workflow as a nested step.

```php
use Token27\NexusAI\Workflows\Node\SubWorkflowNode;

$node = new SubWorkflowNode(
    subWorkflow: $otherWorkflow,
    inputMapping: '_sub_input',
    outputKey: '_sub_output',
);
```

The parent `WorkflowRunner` injects itself into context under `_runner`.

## Node Summary

| Node | Purpose | Key Feature |
|------|---------|-------------|
| ActionNode | Custom closures | Most flexible |
| AINode | LLM calls | Template interpolation, structured output |
| ToolNode | Tool execution | NexusAI tool integration |
| ConditionNode | Branching | True/false routing |
| LoopNode | Iteration | Body + exit condition |
| ParallelNode | Concurrency | PHP Fibers |
| WaitNode | Suspend/resume | Human-in-the-loop and external tasks |
| SubWorkflowNode | Nesting | Workflow composition |

---

> **Next:** [Transitions & Guards](transitions-and-guards.md)
