<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Persistence;

use Token27\NexusAI\Workflows\Contract\WorkflowStoreInterface;
use Token27\NexusAI\Workflows\Enum\WorkflowStatus;
use Token27\NexusAI\Workflows\Exception\PersistenceException;
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;
use Token27\NexusAI\Workflows\ValueObject\WorkflowState;

/**
 * File-based workflow persistence using JSON files.
 *
 * Each workflow snapshot is stored as `{directory}/{workflowName}.json`.
 * The directory is created automatically if it doesn't exist.
 */
final readonly class FileWorkflowStore implements WorkflowStoreInterface
{
    /**
     * @param string $directory Path to the storage directory.
     */
    public function __construct(
        private string $directory,
    ) {
    }

    public function save(WorkflowSnapshot $snapshot): void
    {
        $this->ensureDirectory();
        $path = $this->getPath($snapshot->workflowName);

        try {
            $json = json_encode($snapshot->toArray(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
            file_put_contents($path, $json);
        } catch (\JsonException $e) {
            throw new PersistenceException(
                "Failed to encode workflow snapshot '{$snapshot->workflowName}': {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    public function load(string $workflowName): ?WorkflowSnapshot
    {
        $path = $this->getPath($workflowName);

        if (!file_exists($path)) {
            return null;
        }

        try {
            $content = file_get_contents($path);

            if ($content === false) {
                throw new PersistenceException(
                    "Failed to read workflow snapshot from '{$path}'.",
                );
            }

            /** @var array<string, mixed> $data */
            $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

            return $this->hydrate($data);
        } catch (\JsonException $e) {
            throw new PersistenceException(
                "Failed to decode workflow snapshot '{$workflowName}': {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    public function delete(string $workflowName): void
    {
        $path = $this->getPath($workflowName);

        if (file_exists($path)) {
            unlink($path);
        }
    }

    public function exists(string $workflowName): bool
    {
        return file_exists($this->getPath($workflowName));
    }

    /**
     * @return array<string, WorkflowSnapshot>
     */
    public function all(): array
    {
        $this->ensureDirectory();
        $snapshots = [];
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*.json') ?: [];

        foreach ($files as $file) {
            $name = basename($file, '.json');
            $snapshot = $this->load($name);

            if ($snapshot !== null) {
                $snapshots[$name] = $snapshot;
            }
        }

        return $snapshots;
    }

    /**
     * Builds the full file path for a workflow snapshot.
     */
    private function getPath(string $workflowName): string
    {
        return rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $workflowName . '.json';
    }

    /**
     * Ensures the storage directory exists.
     *
     * @throws PersistenceException If the directory cannot be created.
     */
    private function ensureDirectory(): void
    {
        if (!is_dir($this->directory)) {
            if (!mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
                throw new PersistenceException(
                    "Cannot create storage directory '{$this->directory}'.",
                );
            }
        }
    }

    /**
     * Reconstructs a WorkflowSnapshot from a decoded JSON array.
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
