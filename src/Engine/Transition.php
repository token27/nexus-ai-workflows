<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine;

use Token27\NexusAI\Workflows\Contract\GuardInterface;
use Token27\NexusAI\Workflows\Contract\TransitionInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;

/**
 * A directed edge between two nodes in the workflow graph.
 *
 * Guards (if any) must all pass before this transition is allowed to fire.
 * Transitions are evaluated in priority order by TransitionEvaluator.
 */
final readonly class Transition implements TransitionInterface
{
    /**
     * @param string $from Source node name.
     * @param string $to Target node name.
     * @param array<GuardInterface> $guards Guards that must pass for this transition.
     * @param int $priority Lower = higher priority. Default: 0.
     */
    public function __construct(
        private string $from,
        private string $to,
        private array $guards = [],
        private int $priority = 0,
    ) {
    }

    public function getFrom(): string
    {
        return $this->from;
    }

    public function getTo(): string
    {
        return $this->to;
    }

    /**
     * @return array<GuardInterface>
     */
    public function getGuards(): array
    {
        return $this->guards;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function allGuardsPass(WorkflowContextInterface $context): bool
    {
        foreach ($this->guards as $guard) {
            if (!$guard->evaluate($context)) {
                return false;
            }
        }

        return true;
    }
}
