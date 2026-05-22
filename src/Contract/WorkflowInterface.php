<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Contract;

/**
 * Defines a workflow as a directed graph of nodes connected by transitions.
 *
 * A workflow is immutable once built. The WorkflowBuilder creates instances
 * of this interface. The WorkflowRunner executes them.
 */
interface WorkflowInterface
{
    /**
     * Returns the unique identifier of this workflow.
     */
    public function getName(): string;

    /**
     * Returns the human-readable description.
     */
    public function getDescription(): ?string;

    /**
     * Returns all nodes in the workflow.
     *
     * @return array<string, NodeInterface> Node name => node instance.
     */
    public function getNodes(): array;

    /**
     * Returns a specific node by name.
     *
     * @throws \Token27\NexusAI\Workflows\Exception\WorkflowException If node not found.
     */
    public function getNode(string $name): NodeInterface;

    /**
     * Returns all transitions in the workflow.
     *
     * @return array<TransitionInterface>
     */
    public function getTransitions(): array;

    /**
     * Returns transitions FROM a specific node.
     *
     * @return array<TransitionInterface>
     */
    public function getTransitionsFrom(string $nodeName): array;

    /**
     * Returns the entry node name (first node to execute).
     */
    public function getEntryNode(): string;

    /**
     * Checks if a node name exists in this workflow.
     */
    public function hasNode(string $name): bool;
}
