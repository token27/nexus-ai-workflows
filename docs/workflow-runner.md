# WorkflowRunner

The execution engine that walks workflow graphs.

## Basic Usage

```php
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Runner\WorkflowRunner;

$runner = new WorkflowRunner($registry);
$result = $runner->run($workflow, WorkflowContext::from(['input' => 'data']));
```

## Constructor

```php
$runner = new WorkflowRunner(
    driverRegistry: $registry, // Required: resolves AI and Tool node drivers
    evaluator: $evaluator,     // Optional: custom TransitionEvaluator
    eventBus: $eventBus,       // Optional: observability events
);
```

## WorkflowResult

```php
$result = $runner->run($workflow, $context);

$result->output;     // array<string, mixed>: final context data
$result->state;      // WorkflowState: status, current node, counters, timing
$result->steps;      // array<StepResult>: per-node execution records
$result->transitions;// array<TransitionRecord>: transition history
$result->elapsedMs;  // float: total execution time in milliseconds
```

## Middleware Pipeline

Add cross-cutting concerns via middleware:

```php
$runner->withMiddleware(new LoggingMiddleware());
$runner->withMiddleware(new RetryMiddleware(maxAttempts: 3));
```

### Custom Middleware

```php
use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowRunnerMiddlewareInterface;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

final class TimingMiddleware implements WorkflowRunnerMiddlewareInterface
{
    public function processStep(
        WorkflowContextInterface $context,
        NodeInterface $node,
        callable $next,
    ): StepResult {
        $startedAt = microtime(true);
        $result = $next($context, $node);

        return StepResult::success(
            context: $result->context,
            elapsedMs: $result->elapsedMs,
            metadata: array_merge($result->metadata, [
                'middleware_elapsed_ms' => (microtime(true) - $startedAt) * 1000,
            ]),
        );
    }
}
```

## Resuming Suspended Workflows

When a `WaitNode` suspends execution:

```php
// Initial run: suspends at WaitNode.
$result = $runner->run($workflow, $context);
// $result->isSuspended() === true

// Persist this array in your database, queue payload, file, or cache.
$savedContext = $result->output;
// Includes:
// - _workflow_suspended_node
// - _workflow_resume_signal
// - _workflow_suspended_at

// Later: resume with signal data.
$context = WorkflowContext::from($savedContext);
$resumedResult = $runner->resume($workflow, $context, [
    '_approval' => 'approved',
]);
```

`resume()` starts at the suspended `WaitNode`, consumes the signal, and then follows the next transition. Nodes before the `WaitNode` are not executed again.

This is the recommended pattern for frameworks such as CakePHP when separate tasks or cron jobs process one phase at a time.

## Dependency Injection

The runner automatically injects dependencies into the context for node use:

- `_driver_registry`: `DriverRegistry`, used by AINode and AIGuard
- `_runner`: `WorkflowRunnerInterface`, used by SubWorkflowNode

---

> **Next:** [Context & State](context-and-state.md)
