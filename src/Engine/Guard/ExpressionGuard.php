<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine\Guard;

use Token27\NexusAI\Workflows\Contract\GuardInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;

/**
 * A guard that evaluates a context value against a comparison operator.
 *
 * Provides a declarative way to define guards without closures,
 * which is useful for serialization and debugging. The guard reads
 * a value from the context by key and compares it using one of
 * the supported operators.
 *
 * Usage:
 *   new ExpressionGuard('has_enough_words', 'word_count', '>=', 500)
 *   new ExpressionGuard('status_is_draft', 'status', '===', 'draft')
 *   new ExpressionGuard('role_check', 'role', 'in', ['admin', 'editor'])
 */
final readonly class ExpressionGuard implements GuardInterface
{
    /**
     * @param string $name Human-readable name for debugging.
     * @param string $contextKey Context key to read the value from.
     * @param string $operator Comparison operator: ==, ===, !=, !==, >, <, >=, <=, in, not_in, matches.
     * @param mixed $value Value to compare against.
     */
    public function __construct(
        private string $name,
        private string $contextKey,
        private string $operator,
        private mixed $value,
    ) {
    }

    public function evaluate(WorkflowContextInterface $context): bool
    {
        $contextValue = $context->get($this->contextKey);

        return match ($this->operator) {
            '==' => $contextValue == $this->value,
            '===' => $contextValue === $this->value,
            '!=' => $contextValue != $this->value,
            '!==' => $contextValue !== $this->value,
            '>' => $contextValue > $this->value,
            '<' => $contextValue < $this->value,
            '>=' => $contextValue >= $this->value,
            '<=' => $contextValue <= $this->value,
            'in' => in_array($contextValue, (array) $this->value, true),
            'not_in' => !in_array($contextValue, (array) $this->value, true),
            'matches' => is_string($this->value)
            && is_string($contextValue)
            && preg_match($this->value, $contextValue) === 1,
            default => false,
        };
    }

    public function getName(): string
    {
        return $this->name;
    }
}
