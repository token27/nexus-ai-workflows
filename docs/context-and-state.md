# Context & State

## WorkflowContext

An immutable key-value store that flows through all nodes. Every `with()` call returns a **new** instance.

```php
use Token27\NexusAI\Workflows\Engine\WorkflowContext;

// Create
$ctx = WorkflowContext::empty();
$ctx = WorkflowContext::from(['key' => 'value']);

// Read
$ctx->get('key');                    // 'value'
$ctx->get('missing', 'default');     // 'default'
$ctx->has('key');                    // true
$ctx->all();                         // ['key' => 'value']

// Write (returns NEW instance)
$ctx2 = $ctx->with('new_key', 'new_value');
$ctx3 = $ctx->merge(['a' => 1, 'b' => 2]);
$ctx4 = $ctx->without('key');
```

**Why immutable?**

- Thread-safety in ParallelNode (each Fiber gets its own copy)
- Replay/debugging (each step's input is preserved)
- Predictability (no hidden state mutations)

## WorkflowState

Tracks the execution state of a running workflow:

```php
$result->state->status;       // WorkflowStatus enum
$result->state->currentNode;  // string — name of current/last node
$result->state->history;      // array — transition history
```

### WorkflowStatus

| Status | Description |
|--------|-------------|
| `Pending` | Workflow created but not started |
| `Running` | Currently executing |
| `Completed` | All nodes executed successfully |
| `Failed` | A node threw an exception |
| `Suspended` | Paused at a WaitNode |

## WorkflowResult

The final output of `WorkflowRunner::run()`:

```php
$result->output;      // array<string, mixed> — final context data
$result->state;       // WorkflowState
$result->steps;       // array<StepResult> — per-node results
$result->elapsedMs;   // float — total time in ms
```

### StepResult

Each step in the execution produces a `StepResult`:

```php
$step->nodeName;    // string — which node executed
$step->status;      // 'completed' | 'failed' | 'skipped'
$step->output;      // array — context changes made by this node
$step->elapsedMs;   // float — time for this step
```

---

> **Next:** [Persistence →](persistence.md)
