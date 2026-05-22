<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine;

use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;

/**
 * Immutable key-value store that flows through all nodes during execution.
 *
 * Mirrors the immutability pattern of nexus-ai's Pipeline\Context:
 * every with*() method returns a NEW instance via the factory, never mutating
 * the original. This ensures:
 *
 * - Thread-safety in ParallelNode (each Fiber has its own copy)
 * - Replay/Debugging (each step's input context is preserved)
 * - Predictability (no hidden state mutations)
 */
final readonly class WorkflowContext implements WorkflowContextInterface
{
    /**
     * @param array<string, mixed> $data The context data.
     */
    private function __construct(
        private array $data = [],
    ) {
    }

    public static function empty(): static
    {
        return new self();
    }

    public static function from(array $data): static
    {
        return new self($data);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function with(string $key, mixed $value): static
    {
        $newData = $this->data;
        $newData[$key] = $value;

        return self::from($newData);
    }

    public function without(string $key): static
    {
        $newData = $this->data;
        unset($newData[$key]);

        return self::from($newData);
    }

    public function merge(array $data): static
    {
        return self::from(array_merge($this->data, $data));
    }

    public function all(): array
    {
        return $this->data;
    }
}
