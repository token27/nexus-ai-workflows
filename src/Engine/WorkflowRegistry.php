<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine;

use Token27\NexusAI\Workflows\Contract\WorkflowInterface;
use Token27\NexusAI\Workflows\Exception\WorkflowException;
use Token27\NexusAI\Workflows\Exception\WorkflowNotFoundException;

/**
 * Registry for managing multiple workflow definitions.
 *
 * Patterns after nexus-ai's DriverRegistry: register, resolve, check existence,
 * and unregister workflows by name. Useful for applications with many workflows.
 */
final class WorkflowRegistry
{
    /**
     * Map of workflow name => WorkflowInterface instance.
     *
     * @var array<string, WorkflowInterface>
     */
    private array $workflows = [];

    /**
     * Registers a workflow in the registry.
     *
     * @throws WorkflowException If a workflow with the same name is already registered.
     */
    public function register(WorkflowInterface $workflow): void
    {
        $name = $workflow->getName();

        if (isset($this->workflows[$name])) {
            throw new WorkflowException(
                "Workflow '{$name}' is already registered.",
            );
        }

        $this->workflows[$name] = $workflow;
    }

    /**
     * Returns a workflow by name.
     *
     * @throws WorkflowNotFoundException If the workflow is not registered.
     */
    public function get(string $name): WorkflowInterface
    {
        if (!isset($this->workflows[$name])) {
            throw WorkflowNotFoundException::byName($name, array_keys($this->workflows));
        }

        return $this->workflows[$name];
    }

    /**
     * Checks if a workflow is registered.
     */
    public function has(string $name): bool
    {
        return isset($this->workflows[$name]);
    }

    /**
     * Removes a workflow from the registry.
     */
    public function unregister(string $name): void
    {
        unset($this->workflows[$name]);
    }

    /**
     * Returns all registered workflow names.
     *
     * @return array<string>
     */
    public function names(): array
    {
        return array_keys($this->workflows);
    }
}
