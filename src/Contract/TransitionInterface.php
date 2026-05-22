<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Contract;

/**
 * Defines a transition (edge) between two nodes in the workflow graph.
 *
 * A transition can have guards — conditions that must be satisfied
 * before the transition is allowed to fire. Guards are evaluated in
 * priority order by the TransitionEvaluator.
 */
interface TransitionInterface
{
    /**
     * Returns the source node name.
     */
    public function getFrom(): string;

    /**
     * Returns the target node name.
     */
    public function getTo(): string;

    /**
     * Returns the guards for this transition.
     *
     * @return array<GuardInterface>
     */
    public function getGuards(): array;

    /**
     * Returns the priority of this transition.
     *
     * Lower numbers = higher priority. Default: 0.
     */
    public function getPriority(): int;

    /**
     * Checks if all guards on this transition pass for the given context.
     */
    public function allGuardsPass(WorkflowContextInterface $context): bool;
}
