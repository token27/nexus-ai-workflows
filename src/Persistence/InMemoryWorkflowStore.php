<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Persistence;

use Token27\NexusAI\Workflows\Contract\WorkflowStoreInterface;
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;

/**
 * In-memory workflow store backed by a simple array.
 *
 * Snapshots are lost when the process ends. Ideal for testing
 * and short-lived CLI scripts where persistence is not needed.
 */
final class InMemoryWorkflowStore implements WorkflowStoreInterface
{
    /**
     * Map of workflow name => WorkflowSnapshot.
     *
     * @var array<string, WorkflowSnapshot>
     */
    private array $snapshots = [];

    public function save(WorkflowSnapshot $snapshot): void
    {
        $this->snapshots[$snapshot->workflowName] = $snapshot;
    }

    public function load(string $workflowName): ?WorkflowSnapshot
    {
        return $this->snapshots[$workflowName] ?? null;
    }

    public function delete(string $workflowName): void
    {
        unset($this->snapshots[$workflowName]);
    }

    public function exists(string $workflowName): bool
    {
        return isset($this->snapshots[$workflowName]);
    }

    /**
     * @return array<string, WorkflowSnapshot>
     */
    public function all(): array
    {
        return $this->snapshots;
    }
}
