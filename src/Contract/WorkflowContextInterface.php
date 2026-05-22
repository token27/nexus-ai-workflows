<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Contract;

/**
 * Immutable key-value store that flows through all nodes during execution.
 *
 * Each with*() method returns a NEW instance — the original is never mutated.
 * This ensures thread-safety in ParallelNode (each Fiber works with its own copy)
 * and enables replay/debugging by recording the exact state at each step.
 *
 * Mirrors the immutability pattern of nexus-ai's Pipeline\Context.
 *
 * @see \Token27\NexusAI\Pipeline\Context
 */
interface WorkflowContextInterface
{
    /**
     * Returns an empty context.
     */
    public static function empty(): static;

    /**
     * Creates a context with initial data.
     *
     * @param array<string, mixed> $data Key-value pairs.
     */
    public static function from(array $data): static;

    /**
     * Reads a value from the context, returning $default if the key is absent.
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Checks whether a key exists in the context.
     */
    public function has(string $key): bool;

    /**
     * Returns a NEW context with the given key set to $value.
     *
     * The original context is NOT modified.
     */
    public function with(string $key, mixed $value): static;

    /**
     * Returns a NEW context with the given key removed.
     *
     * The original context is NOT modified.
     */
    public function without(string $key): static;

    /**
     * Returns a NEW context with the given array merged into the data.
     *
     * Uses array_merge semantics — later keys overwrite earlier ones.
     *
     * @param array<string, mixed> $data Key-value pairs to merge.
     */
    public function merge(array $data): static;

    /**
     * Returns all context data as an array.
     *
     * @return array<string, mixed>
     */
    public function all(): array;
}
