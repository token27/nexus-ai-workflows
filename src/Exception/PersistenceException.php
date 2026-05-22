<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Thrown when workflow persistence operations fail.
 *
 * Examples: directory not writable, file corrupted, JSON decode error.
 */
final class PersistenceException extends WorkflowException
{
}
