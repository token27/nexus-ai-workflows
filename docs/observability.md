# Observability

The workflow engine emits structured events via NexusAI's `EventBus`.

## Setup

```php
use Token27\NexusAI\Observability\EventBus;
use Token27\NexusAI\Workflows\Runner\WorkflowRunner;

$eventBus = new EventBus();
$eventBus->listen('workflow.*', function (string $event, $source, $data) {
    echo "[{$event}] " . get_class($data) . "\n";
});

$runner = new WorkflowRunner($registry, eventBus: $eventBus);
```

## Event DTOs

| Event | DTO Class | Emitted When |
|-------|-----------|--------------|
| `workflow.started` | `WorkflowStarted` | Workflow execution begins |
| `workflow.completed` | `WorkflowCompleted` | Workflow finishes successfully |
| `workflow.failed` | `WorkflowFailed` | Workflow throws an exception |
| `workflow.suspended` | `WorkflowSuspended` | WaitNode suspends execution |
| `workflow.resumed` | `WorkflowResumed` | Suspended workflow resumes |
| `step.started` | `StepStarted` | A node begins execution |
| `step.completed` | `StepCompleted` | A node completes |
| `step.failed` | `StepFailed` | A node throws an exception |
| `transition.occurred` | `TransitionOccurred` | A transition fires |

## Listening to Specific Events

```php
use Token27\NexusAI\Workflows\Observability\Event\StepCompleted;

$eventBus->listen('step.completed', function (string $event, $source, StepCompleted $data) {
    echo "Node '{$data->nodeName}' completed in {$data->elapsedMs}ms\n";
});
```

## Event Data

All events are typed readonly DTOs. Example:

```php
// WorkflowStarted
$data->workflowName;   // string
$data->timestamp;       // float

// StepCompleted
$data->nodeName;       // string
$data->elapsedMs;      // float
$data->outputKeys;     // array<string>

// WorkflowFailed
$data->workflowName;   // string
$data->error;          // string
$data->failedNode;     // string
```

---

> **Next:** [Testing →](testing.md)
