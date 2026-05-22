# Getting Started

## Requirements

- PHP 8.3 or higher
- [token27/nexus-ai](https://github.com/token27/nexus-ai) ^1.0
- A PSR-18 HTTP client (e.g., Guzzle)

## Installation

```bash
composer require token27/nexus-ai-workflows
```

This will also install `nexus-ai` as a dependency.

## Your First Workflow

```php
use Token27\NexusAI\Driver\DriverRegistry;
use Token27\NexusAI\Driver\OpenAI\OpenAIDriver;
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Runner\WorkflowRunner;

// 1. Set up the driver registry
$registry = new DriverRegistry();
$registry->register('openai', fn () => new OpenAIDriver(
    apiKey: $_ENV['OPENAI_API_KEY'],
    httpClient: new \GuzzleHttp\Client(),
    requestFactory: new \GuzzleHttp\Psr7\HttpFactory(),
    streamFactory: new \GuzzleHttp\Psr7\HttpFactory(),
));

// 2. Define a workflow
$workflow = WorkflowBuilder::named('hello-world', 'A simple AI workflow')
    ->addAINode(
        name: 'greet',
        provider: 'openai',
        model: 'gpt-4o',
        prompt: 'Say hello to the user in a creative way.',
        outputKey: 'greeting',
    )
    ->build();

// 3. Execute
$runner = new WorkflowRunner($registry);
$result = $runner->run($workflow, WorkflowContext::empty());

echo $result->output['greeting'];
```

## Multi-Step Workflow

```php
$workflow = WorkflowBuilder::named('research-pipeline')
    ->addAINode('research', 'openai', 'gpt-4o', 'Research: {{_input}}', outputKey: 'research')
    ->addAINode('summarize', 'openai', 'gpt-4o', 'Summarize: {{research}}', outputKey: 'summary')
    ->addActionNode('format', fn ($ctx) => $ctx->with('final', '## Summary\n' . $ctx->get('summary')))
    ->addTransition('research', 'summarize')
    ->addTransition('summarize', 'format')
    ->build();

$result = $runner->run($workflow, WorkflowContext::from(['_input' => 'PHP Fibers']));
echo $result->output['final'];
```

## Key Concepts

| Concept | Description |
|---------|-------------|
| **Workflow** | An immutable directed graph of nodes connected by transitions |
| **Node** | A single unit of work (AI call, closure, condition, etc.) |
| **Transition** | A directed edge between two nodes, optionally guarded |
| **WorkflowContext** | An immutable key-value store flowing through nodes |
| **WorkflowRunner** | The execution engine that walks the graph |
| **WorkflowResult** | The final output: state, output data, steps, elapsed time |

---

> **Next:** [WorkflowBuilder →](workflow-builder.md)
