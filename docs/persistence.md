# Persistence

Workflow state can be persisted for suspend/resume patterns, long-running processes, and crash recovery.

## WorkflowStore Interface

```php
use Token27\NexusAI\Workflows\Contract\WorkflowStoreInterface;
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;

interface WorkflowStoreInterface
{
    public function save(WorkflowSnapshot $snapshot): void;
    public function load(string $workflowName): ?WorkflowSnapshot;
    public function delete(string $workflowName): void;
    public function exists(string $workflowName): bool;

    /** @return array<string, WorkflowSnapshot> */
    public function all(): array;
}
```

## WorkflowSnapshot

A snapshot stores:

- workflow name
- `WorkflowState`
- context data
- completed step records
- transition records
- creation time

```php
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;

$snapshot = new WorkflowSnapshot(
    workflowName: $workflow->getName(),
    state: $result->state,
    contextData: $result->output,
    completedSteps: $result->steps,
    transitions: $result->transitions,
    createdAt: microtime(true),
);
```

## FileWorkflowStore

Stores workflow snapshots as JSON files on disk:

```php
use Token27\NexusAI\Workflows\Persistence\FileWorkflowStore;

$store = new FileWorkflowStore('/path/to/workflows');

$store->save($snapshot);
$snapshot = $store->load($workflow->getName());
$store->delete($workflow->getName());
```

## CacheWorkflowStore

Stores workflow snapshots in a PSR-16 compatible cache:

```php
use Token27\NexusAI\Workflows\Persistence\CacheWorkflowStore;

$store = new CacheWorkflowStore($psr16Cache, ttl: 3600);
$store->save($snapshot);
```

## InMemoryWorkflowStore

Useful for tests:

```php
use Token27\NexusAI\Workflows\Persistence\InMemoryWorkflowStore;

$store = new InMemoryWorkflowStore();
$store->save($snapshot);
```

## Suspend/Resume Pattern

```php
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;

// 1. Build workflow with a WaitNode.
$workflow = WorkflowBuilder::named('approval-flow')
    ->addAINode('draft', 'openai', 'gpt-4o', 'Draft a proposal', outputKey: 'proposal')
    ->addWaitNode('wait_approval', signalKey: '_approved')
    ->addActionNode('publish', fn ($ctx) => $ctx->with('status', 'published'))
    ->addTransition('draft', 'wait_approval')
    ->addTransition('wait_approval', 'publish')
    ->build();

// 2. Run: suspends at WaitNode.
$result = $runner->run($workflow, WorkflowContext::empty());

$store->save(new WorkflowSnapshot(
    workflowName: 'approval-flow',
    state: $result->state,
    contextData: $result->output,
    completedSteps: $result->steps,
    transitions: $result->transitions,
    createdAt: microtime(true),
));

// 3. Later: resume with approval.
$snapshot = $store->load('approval-flow');
$result = $runner->resume($workflow, WorkflowContext::from($snapshot->contextData), [
    '_approved' => true,
]);

$store->delete('approval-flow');
```

---

> **Next:** [Observability](observability.md)
