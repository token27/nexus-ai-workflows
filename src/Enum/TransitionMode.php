<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Enum;

/**
 * Controls how the TransitionEvaluator selects the next transition
 * when multiple transitions are available from a single node.
 */
enum TransitionMode: string
{
    /**
     * Evaluate guards in priority order. The first transition whose guards
     * all pass is selected.
     */
    case Priority = 'priority';

    /**
     * Evaluate ALL transitions and take the first that passes.
     * Alias for Priority but semantically clearer for certain use cases.
     */
    case FirstMatch = 'first_match';

    /**
     * All transitions are required to pass. If any fails, the workflow fails.
     * Used for parallel splits where all branches must proceed.
     */
    case All = 'all';
}
