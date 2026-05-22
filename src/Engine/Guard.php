<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine;

use Token27\NexusAI\Workflows\Contract\GuardInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;

/**
 * A predicate that evaluates whether a transition is allowed.
 *
 * Guards are composable via logical AND/OR through static factory methods.
 * Each guard has a name for debugging — when a transition is blocked,
 * the TransitionEvaluator can report exactly which guard failed.
 */
final readonly class Guard implements GuardInterface
{
    /**
     * @param string $name Human-readable name for debugging.
     * @param \Closure $callback Callable(context): bool — the predicate.
     */
    private function __construct(
        private string $name,
        private \Closure $callback,
    ) {
    }

    public function evaluate(WorkflowContextInterface $context): bool
    {
        return ($this->callback)($context);
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Creates a guard from a user-provided closure.
     *
     * @param string $name Guard name for debugging.
     * @param \Closure $callback Callable(context): bool.
     */
    public static function callback(string $name, \Closure $callback): self
    {
        return new self($name, $callback);
    }

    /**
     * Guard that passes if the context has a specific key.
     */
    public static function contextHas(string $name, string $key): self
    {
        return new self(
            $name,
            static fn (WorkflowContextInterface $context): bool => $context->has($key),
        );
    }

    /**
     * Guard that passes if a context key equals a specific value.
     */
    public static function contextEquals(string $name, string $key, mixed $value): self
    {
        return new self(
            $name,
            static fn (WorkflowContextInterface $context): bool => $context->get($key) === $value,
        );
    }

    /**
     * Logical AND — all guards must pass.
     */
    public static function all(string $name, GuardInterface ...$guards): self
    {
        return new self(
            $name,
            static function (WorkflowContextInterface $context) use ($guards): bool {
                foreach ($guards as $guard) {
                    if (!$guard->evaluate($context)) {
                        return false;
                    }
                }

                return true;
            },
        );
    }

    /**
     * Logical OR — at least one guard must pass.
     */
    public static function any(string $name, GuardInterface ...$guards): self
    {
        return new self(
            $name,
            static function (WorkflowContextInterface $context) use ($guards): bool {
                foreach ($guards as $guard) {
                    if ($guard->evaluate($context)) {
                        return true;
                    }
                }

                return false;
            },
        );
    }
}
