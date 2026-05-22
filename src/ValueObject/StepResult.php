<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\ValueObject;

use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;

/**
 * Immutable result of executing a single workflow node.
 *
 * Contains the updated context, success/failure flag, timing,
 * and arbitrary metadata for the runner to inspect.
 */
final readonly class StepResult
{
    /**
     * @param WorkflowContextInterface $context The context AFTER node execution.
     * @param bool $success Whether the step completed successfully.
     * @param string|null $error Error message if the step failed.
     * @param float $elapsedMs Milliseconds the step took.
     * @param array<string, mixed> $metadata Arbitrary node-specific metadata.
     */
    public function __construct(
        public WorkflowContextInterface $context,
        public bool $success = true,
        public ?string $error = null,
        public float $elapsedMs = 0.0,
        public array $metadata = [],
    ) {
    }

    /**
     * Factory for a successful step.
     *
     * @param array<string, mixed> $metadata
     */
    public static function success(
        WorkflowContextInterface $context,
        float $elapsedMs = 0.0,
        array $metadata = [],
    ): self {
        return new self(
            context: $context,
            success: true,
            elapsedMs: $elapsedMs,
            metadata: $metadata,
        );
    }

    /**
     * Factory for a failed step.
     *
     * @param array<string, mixed> $metadata
     */
    public static function failure(
        WorkflowContextInterface $context,
        string $error,
        float $elapsedMs = 0.0,
        array $metadata = [],
    ): self {
        return new self(
            context: $context,
            success: false,
            error: $error,
            elapsedMs: $elapsedMs,
            metadata: $metadata,
        );
    }
}
