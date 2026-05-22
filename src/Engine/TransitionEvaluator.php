<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine;

use Token27\NexusAI\Workflows\Contract\TransitionInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\TransitionMode;
use Token27\NexusAI\Workflows\Exception\TransitionNotFoundException;

/**
 * Evaluates which transition to take from a given node.
 *
 * Supports Priority and FirstMatch modes. Guards are evaluated in
 * priority order — the first transition whose guards all pass wins.
 *
 * If the context contains '_next_node' (set by ConditionNode),
 * the evaluator looks for a transition whose target matches that value.
 */
final class TransitionEvaluator
{
    /**
     * Evaluates available transitions and returns the one that should fire.
     *
     * Algorithm:
     * 1. If context has '_next_node', find the transition whose target matches.
     * 2. Otherwise, evaluate guards by priority. The first transition whose
     *    guards all pass is selected.
     * 3. If no transition qualifies, throw TransitionNotFoundException.
     *
     * @param array<TransitionInterface> $transitions Available transitions from the current node.
     * @param WorkflowContextInterface $context Current workflow context.
     * @param TransitionMode $mode Evaluation strategy.
     * @return TransitionInterface The selected transition.
     *
     * @throws TransitionNotFoundException If no transition qualifies.
     */
    public function evaluate(
        array $transitions,
        WorkflowContextInterface $context,
        TransitionMode $mode = TransitionMode::Priority,
    ): TransitionInterface {
        if ($transitions === []) {
            throw new TransitionNotFoundException(
                message: 'No transitions available from the current node.',
            );
        }

        // If context has an explicit next node (from ConditionNode), use it
        if ($context->has('_next_node')) {
            $nextNode = (string) $context->get('_next_node');

            foreach ($transitions as $transition) {
                if ($transition->getTo() === $nextNode) {
                    return $transition;
                }
            }

            throw new TransitionNotFoundException(
                message: "No transition found to node '{$nextNode}'.",
            );
        }

        // Sort by priority (lower = higher priority)
        $sorted = $transitions;
        usort($sorted, static fn (TransitionInterface $a, TransitionInterface $b): int => $a->getPriority() <=> $b->getPriority());

        foreach ($sorted as $transition) {
            if ($transition->allGuardsPass($context)) {
                return $transition;
            }
        }

        throw new TransitionNotFoundException(
            message: 'No transition has all guards satisfied.',
        );
    }

    /**
     * Evaluates and returns guard results for all transitions from a node.
     *
     * Useful for debugging and observability — shows which guards passed/failed.
     *
     * @param array<TransitionInterface> $transitions
     * @return array<string, array<string, bool>> Transition "from->to" => guard name => passed.
     */
    public function evaluateGuardResults(
        array $transitions,
        WorkflowContextInterface $context,
    ): array {
        $results = [];

        foreach ($transitions as $transition) {
            $key = "{$transition->getFrom()}->{$transition->getTo()}";
            $results[$key] = [];

            foreach ($transition->getGuards() as $guard) {
                $results[$key][$guard->getName()] = $guard->evaluate($context);
            }
        }

        return $results;
    }
}
