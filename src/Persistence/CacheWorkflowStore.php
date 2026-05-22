<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Persistence;

use Psr\SimpleCache\CacheInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowStoreInterface;
use Token27\NexusAI\Workflows\Enum\WorkflowStatus;
use Token27\NexusAI\Workflows\Exception\PersistenceException;
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;
use Token27\NexusAI\Workflows\ValueObject\WorkflowState;

/**
 * Workflow persistence backed by PSR-16 SimpleCache.
 *
 * Ideal for production environments with Redis, Memcached, APCu,
 * or any PSR-16 adapter. Snapshots are stored as JSON strings
 * with a configurable TTL and key prefix.
 *
 * @see \Psr\SimpleCache\CacheInterface
 * @see \Token27\NexusAI\Pipeline\Middleware\CacheMiddleware — same PSR-16 pattern in nexus-ai.
 */
final readonly class CacheWorkflowStore implements WorkflowStoreInterface
{
    /**
     * @param CacheInterface $cache PSR-16 cache implementation (Redis, Memcached, etc.).
     * @param int $ttl Time-to-live in seconds for stored snapshots. Default: 24 hours.
     * @param string $prefix Key prefix to avoid collisions with other cache entries.
     */
    public function __construct(
        private CacheInterface $cache,
        private int $ttl = 86400,
        private string $prefix = 'wf:',
    ) {
    }

    public function save(WorkflowSnapshot $snapshot): void
    {
        $key = $this->buildKey($snapshot->workflowName);

        try {
            $json = json_encode($snapshot->toArray(), JSON_THROW_ON_ERROR);
            $this->cache->set($key, $json, $this->ttl);
        } catch (\Throwable $e) {
            throw new PersistenceException(
                "Failed to save workflow snapshot '{$snapshot->workflowName}' to cache: {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    public function load(string $workflowName): ?WorkflowSnapshot
    {
        $key = $this->buildKey($workflowName);

        try {
            $cached = $this->cache->get($key);

            if ($cached === null) {
                return null;
            }

            if (!is_string($cached)) {
                return null;
            }

            /** @var array<string, mixed> $data */
            $data = json_decode($cached, true, flags: JSON_THROW_ON_ERROR);

            return $this->hydrate($data);
        } catch (\JsonException $e) {
            throw new PersistenceException(
                "Failed to decode workflow snapshot '{$workflowName}' from cache: {$e->getMessage()}",
                previous: $e,
            );
        } catch (\Throwable $e) {
            throw new PersistenceException(
                "Failed to load workflow snapshot '{$workflowName}' from cache: {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    public function delete(string $workflowName): void
    {
        $this->cache->delete($this->buildKey($workflowName));
    }

    public function exists(string $workflowName): bool
    {
        return $this->cache->has($this->buildKey($workflowName));
    }

    /**
     * PSR-16 does not provide key iteration, so this method
     * returns an empty array. Use InMemoryWorkflowStore or
     * FileWorkflowStore if you need to enumerate all snapshots.
     *
     * @return array<string, WorkflowSnapshot> Always empty — PSR-16 has no iteration.
     */
    public function all(): array
    {
        return [];
    }

    /**
     * Builds the cache key for a workflow name.
     */
    private function buildKey(string $workflowName): string
    {
        return $this->prefix . $workflowName;
    }

    /**
     * Reconstructs a WorkflowSnapshot from a decoded JSON array.
     *
     * Same hydration logic as FileWorkflowStore::hydrate().
     *
     * @param array<string, mixed> $data
     */
    private function hydrate(array $data): WorkflowSnapshot
    {
        $stateData = $data['state'] ?? [];

        $state = new WorkflowState(
            status: WorkflowStatus::from($stateData['status'] ?? 'pending'),
            currentNode: $stateData['currentNode'] ?? '',
            stepCount: (int) ($stateData['stepCount'] ?? 0),
            startedAt: (float) ($stateData['startedAt'] ?? 0.0),
            completedAt: isset($stateData['completedAt']) ? (float) $stateData['completedAt'] : null,
            metadata: $stateData['metadata'] ?? [],
        );

        return new WorkflowSnapshot(
            workflowName: $data['workflowName'] ?? '',
            state: $state,
            contextData: $data['contextData'] ?? [],
            createdAt: (float) ($data['createdAt'] ?? 0.0),
        );
    }
}
