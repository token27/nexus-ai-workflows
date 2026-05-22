# NexusAI Workflows

[![CI](https://github.com/token27/nexus-ai-workflows/actions/workflows/ci.yml/badge.svg)](https://github.com/token27/nexus-ai-workflows/actions)
[![Latest Version](https://img.shields.io/packagist/v/token27/nexus-ai-workflows.svg?style=flat-square)](https://packagist.org/packages/token27/nexus-ai-workflows)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://php.net)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

A graph-based workflow orchestration engine for PHP 8.3+. Define directed workflow graphs of nodes: AI calls, tool executions, conditionals, loops, parallel branches, waits, and sub-workflows. Run them with middleware, guards, persistence stores, resumable execution, and observability.

Built on top of [NexusAI](https://github.com/token27/nexus-ai) for seamless LLM integration.

## Features

- **Fluent WorkflowBuilder**: declarative, chainable API for constructing workflow graphs
- **8 node types**: ActionNode, AINode, ToolNode, ConditionNode, LoopNode, ParallelNode, WaitNode, SubWorkflowNode
- **WorkflowRunner**: executes graphs following transitions until completion, failure, or suspension
- **Resumable execution**: WaitNode suspends a workflow and `resume()` continues from the suspended node without re-running previous steps
- **Transition guards**: ExpressionGuard closures and AIGuard LLM-based decisions
- **Middleware pipeline**: onion architecture for cross-cutting concerns per step
- **Persistence stores**: FileWorkflowStore, CacheWorkflowStore, and InMemoryWorkflowStore for workflow snapshots
- **Observability**: EventBus integration with typed workflow event DTOs
- **FakeWorkflowRunner**: testing without HTTP calls, with assertion helpers
- **Immutable context**: thread-safe WorkflowContext that flows through nodes

## Installation

```bash
composer require token27/nexus-ai-workflows
```

Requires [nexus-ai](https://github.com/token27/nexus-ai) as a dependency:

```bash
composer require token27/nexus-ai guzzlehttp/guzzle
```

## Quick Start

```php
use Token27\NexusAI\Driver\DriverRegistry;
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Runner\WorkflowRunner;

// 1. Register your LLM drivers.
$registry = new DriverRegistry();
$registry->register('openai', fn () => /* your OpenAI driver */);

// 2. Build a workflow.
$workflow = WorkflowBuilder::named('research-pipeline')
    ->addAINode('analyze', 'openai', 'gpt-4o', 'Analyze this topic: {{_input}}')
    ->addActionNode('format', fn ($ctx) => $ctx->with('output', strtoupper($ctx->get('output'))))
    ->addTransition('analyze', 'format')
    ->build();

// 3. Run it.
$runner = new WorkflowRunner($registry);
$result = $runner->run($workflow, WorkflowContext::from(['_input' => 'PHP async']));

echo $result->output['output'];
echo $result->elapsedMs;
```

## Examples

Runnable examples are available in [`examples/`](examples/):

- [`01-basic-action-workflow.php`](examples/01-basic-action-workflow.php): pure PHP workflow without AI calls
- [`02-fake-ai-workflow.php`](examples/02-fake-ai-workflow.php): test an AI workflow with `FakeWorkflowRunner`
- [`03-suspend-resume-tasks.php`](examples/03-suspend-resume-tasks.php): CakePHP-style multi-task suspend/resume flow
- [`04-branch-loop-workflow.php`](examples/04-branch-loop-workflow.php): branching and loops

Run one locally after `composer install`:

```bash
php examples/03-suspend-resume-tasks.php
```

## Documentation

Full documentation is available in the [`docs/`](docs/) directory:

- [Getting Started](docs/getting-started.md)
- [WorkflowBuilder](docs/workflow-builder.md)
- [Node Types](docs/node-types.md)
- [Transitions & Guards](docs/transitions-and-guards.md)
- [WorkflowRunner](docs/workflow-runner.md)
- [Context & State](docs/context-and-state.md)
- [Persistence](docs/persistence.md)
- [Observability](docs/observability.md)
- [Testing](docs/testing.md)

## Architecture

```text
WorkflowBuilder::named('my-flow')     <- Define the graph
    ->addAINode(...)                  <- Add nodes
    ->addTransition(...)              <- Connect with transitions
    ->build()                         <- Immutable Workflow

WorkflowRunner::run(workflow, ctx)    <- Execute the graph
    +-- Middleware pipeline           <- Cross-cutting concerns
    +-- Node::execute(ctx) -> ctx     <- Each node transforms context
    +-- TransitionEvaluator           <- Guards + priority routing
    +-- EventBus                      <- Observability events
```

## Requirements

- PHP 8.3 or higher
- [token27/nexus-ai](https://github.com/token27/nexus-ai) ^1.0

## License

MIT. Please see [LICENSE](LICENSE) for more information.
