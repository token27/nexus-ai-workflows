# WorkflowBuilder

Fluent, chainable API for defining workflow graphs. Every workflow starts here.

## Creating a Workflow

```php
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;

$workflow = WorkflowBuilder::named('my-workflow', 'Optional description')
    ->addActionNode('step1', fn ($ctx) => $ctx->with('result', 'done'))
    ->build();
```

## Adding Nodes

### ActionNode — Custom Logic

```php
->addActionNode('transform', fn ($ctx) => $ctx->with('upper', strtoupper($ctx->get('text'))))
```

### AINode — LLM Call

```php
->addAINode(
    name: 'generate',
    provider: 'openai',
    model: 'gpt-4o',
    prompt: 'Write a haiku about {{topic}}',
    systemPrompt: 'You are a poet.',          // optional
    outputClass: HaikuDTO::class,             // optional — structured output
    temperature: 0.9,                          // optional
    maxTokens: 100,                            // optional
    outputKey: 'haiku',                        // default: 'output'
)
```

### ToolNode — Tool Execution

```php
use Token27\NexusAI\Tool\Tool;

$tool = Tool::make('calculator', 'Performs math')
    ->addProperty('expression', 'string', 'The math expression');

->addToolNode('calc', $tool, inputKey: 'tool_input', outputKey: 'tool_output')
```

### ConditionNode — Branching

```php
->addConditionNode(
    name: 'check_score',
    condition: fn ($ctx) => $ctx->get('score') > 80,
    trueBranch: 'pass_node',
    falseBranch: 'fail_node',
)
```

### LoopNode — Iteration

```php
->addLoopNode(
    name: 'retry',
    body: fn ($ctx, $i) => $ctx->with('attempt', $i),
    exitCondition: fn ($ctx, $i) => $ctx->get('success') === true,
    maxIterations: 5,
)
```

### ParallelNode — Concurrent Execution

```php
->addParallelNode('research_all', [
    'topic_a' => new ActionNode(fn ($ctx) => $ctx->with('a', 'result A')),
    'topic_b' => new ActionNode(fn ($ctx) => $ctx->with('b', 'result B')),
], mergeStrategy: 'merge_all')
```

### WaitNode — Human-in-the-Loop

```php
->addWaitNode('approval', signalKey: '_resume_signal', timeoutSeconds: 3600)
```

### SubWorkflowNode — Nested Workflows

```php
->addSubWorkflowNode('sub', $anotherWorkflow, inputMapping: '_sub_input', outputKey: '_sub_output')
```

## Connecting Nodes with Transitions

```php
->addTransition('step1', 'step2')
->addTransition('step2', 'step3')
```

Nodes execute in the order defined by transitions. The first node added is the entry point.

## Complete Example

```php
$workflow = WorkflowBuilder::named('content-pipeline')
    ->addAINode('draft', 'openai', 'gpt-4o', 'Write about: {{_input}}', outputKey: 'draft')
    ->addAINode('review', 'openai', 'gpt-4o', 'Review this: {{draft}}', outputKey: 'review')
    ->addConditionNode('quality_check', fn ($ctx) => str_contains($ctx->get('review'), 'approved'), 'publish', 'revise')
    ->addActionNode('publish', fn ($ctx) => $ctx->with('status', 'published'))
    ->addActionNode('revise', fn ($ctx) => $ctx->with('status', 'needs_revision'))
    ->addTransition('draft', 'review')
    ->addTransition('review', 'quality_check')
    ->build();
```

---

> **Next:** [Node Types →](node-types.md)
