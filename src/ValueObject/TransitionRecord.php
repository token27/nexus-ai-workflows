<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\ValueObject;

/**
 * Immutable record of a single transition that occurred during execution.
 *
 * Stores the source node, target node, timestamp, and guard evaluation results
 * for debugging and observability.
 */
final readonly class TransitionRecord
{
    /**
     * @param string $from Source node name.
     * @param string $to Target node name.
     * @param float $timestamp Microtime when the transition occurred.
     * @param array<string, bool> $guardResults Guard name => whether it passed.
     */
    public function __construct(
        public string $from,
        public string $to,
        public float $timestamp = 0.0,
        public array $guardResults = [],
    ) {
    }

    /**
     * Creates a transition record with the current microtime.
     *
     * @param array<string, bool> $guardResults
     */
    public static function occurred(
        string $from,
        string $to,
        array $guardResults = [],
    ): self {
        return new self(
            from: $from,
            to: $to,
            timestamp: microtime(true),
            guardResults: $guardResults,
        );
    }
}
