<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Contract;

use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;

/**
 * Persistence contract for saving and restoring workflow execution state.
 *
 * Implementations can store snapshots in memory (testing), files,
 * PSR-16 caches, databases, or any other backend.
 */
interface WorkflowStoreInterface
{
    /**
     * Persists a workflow snapshot.
     *
     * @throws \Token27\NexusAI\Workflows\Exception\PersistenceException On storage failure.
     */
    public function save(WorkflowSnapshot $snapshot): void;

    /**
     * Loads a workflow snapshot by workflow name.
     *
     * @return WorkflowSnapshot|null The snapshot, or null if not found.
     *
     * @throws \Token27\NexusAI\Workflows\Exception\PersistenceException On read failure.
     */
    public function load(string $workflowName): ?WorkflowSnapshot;

    /**
     * Deletes a workflow snapshot.
     */
    public function delete(string $workflowName): void;

    /**
     * Checks if a snapshot exists for the given workflow name.
     */
    public function exists(string $workflowName): bool;

    /**
     * Returns all stored snapshots.
     *
     * @return array<string, WorkflowSnapshot>
     */
    public function all(): array;
}
