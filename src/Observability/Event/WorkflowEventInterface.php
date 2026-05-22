<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Observability\Event;

/**
 * Common interface for all workflow observability events.
 *
 * Every event carries the workflow name and a high-resolution timestamp
 * for latency measurement and tracing.
 *
 * @see \Token27\NexusAI\Observability\EventBus
 */
interface WorkflowEventInterface
{
    /**
     * Returns the name of the workflow that generated this event.
     */
    public function getWorkflowName(): string;

    /**
     * Returns the microtime timestamp when the event was created.
     */
    public function getTimestamp(): float;
}
