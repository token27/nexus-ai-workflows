# Transitions & Guards

Transitions connect nodes in the workflow graph. Guards control which transitions are allowed.

## Basic Transitions

```php
$workflow = WorkflowBuilder::named('pipeline')
    ->addActionNode('step1', fn ($ctx) => $ctx->with('a', 1))
    ->addActionNode('step2', fn ($ctx) => $ctx->with('b', 2))
    ->addActionNode('step3', fn ($ctx) => $ctx->with('c', 3))
    ->addTransition('step1', 'step2')
    ->addTransition('step2', 'step3')
    ->build();
```

## Guarded Transitions

Guards determine whether a transition is allowed at runtime.

### ExpressionGuard

Evaluates a closure against the current context:

```php
use Token27\NexusAI\Workflows\Engine\Guard\ExpressionGuard;

->addGuardedTransition(
    from: 'evaluate',
    to: 'approve',
    guard: new ExpressionGuard(fn ($ctx) => $ctx->get('score') > 80),
)
->addGuardedTransition(
    from: 'evaluate',
    to: 'reject',
    guard: new ExpressionGuard(fn ($ctx) => $ctx->get('score') <= 80),
)
```

### AIGuard

Uses an LLM to make routing decisions:

```php
use Token27\NexusAI\Workflows\Engine\Guard\AIGuard;

->addGuardedTransition(
    from: 'review',
    to: 'publish',
    guard: new AIGuard(
        provider: 'openai',
        model: 'gpt-4o',
        prompt: 'Should this content be published? Context: {{_review_output}}. Answer YES or NO.',
        expectedAnswer: 'YES',
    ),
)
```

## Transition Priority

When multiple transitions share the same source, priority determines evaluation order (lower = higher priority):

```php
->addTransition('router', 'fast_path', guards: [$fastGuard], priority: 0)
->addTransition('router', 'slow_path', guards: [$slowGuard], priority: 1)
->addTransition('router', 'fallback', guards: [], priority: 99)  // no guard = always allowed
```

## Custom Guards

Implement `GuardInterface`:

```php
use Token27\NexusAI\Workflows\Contract\GuardInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;

final class RateLimitGuard implements GuardInterface
{
    public function evaluate(WorkflowContextInterface $context): bool
    {
        return $context->get('request_count', 0) < 100;
    }

    public function getReason(): string
    {
        return 'Rate limit exceeded';
    }
}
```

## TransitionEvaluator

The `TransitionEvaluator` handles guard evaluation internally. You can customize it:

```php
use Token27\NexusAI\Workflows\Engine\TransitionEvaluator;

$evaluator = new TransitionEvaluator();
$runner = new WorkflowRunner($registry, $evaluator);
```

---

> **Next:** [WorkflowRunner →](workflow-runner.md)
