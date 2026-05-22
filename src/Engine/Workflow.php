<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine;

use Token27\NexusAI\Workflows\Contract\NodeInterface;
use Token27\NexusAI\Workflows\Contract\TransitionInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowInterface;
use Token27\NexusAI\Workflows\Exception\WorkflowException;

/**
 * Immutable directed graph of nodes connected by transitions.
 *
 * Created by WorkflowBuilder and executed by WorkflowRunner.
 * Once built, the graph structure cannot be modified.
 */
final readonly class Workflow implements WorkflowInterface
{
    /**
     * @param string $name Unique workflow identifier.
     * @param string|null $description Human-readable description.
     * @param array<string, NodeInterface> $nodes All nodes keyed by name.
     * @param array<TransitionInterface> $transitions All transitions.
     * @param string $entryNode The first node to execute.
     */
    public function __construct(
        private string $name,
        private ?string $description,
        private array $nodes,
        private array $transitions,
        private string $entryNode,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function getNode(string $name): NodeInterface
    {
        if (!isset($this->nodes[$name])) {
            throw new WorkflowException(
                "Node '{$name}' not found in workflow '{$this->name}'.",
            );
        }

        return $this->nodes[$name];
    }

    public function getTransitions(): array
    {
        return $this->transitions;
    }

    public function getTransitionsFrom(string $nodeName): array
    {
        return array_values(array_filter(
            $this->transitions,
            static fn (TransitionInterface $t): bool => $t->getFrom() === $nodeName,
        ));
    }

    public function getEntryNode(): string
    {
        return $this->entryNode;
    }

    public function hasNode(string $name): bool
    {
        return isset($this->nodes[$name]);
    }
}
