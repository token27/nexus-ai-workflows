<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Exception;

/**
 * Base exception for all nexus-ai-workflows errors.
 *
 * Extends RuntimeException for unchecked exception semantics —
 * workflow execution failures are runtime errors, not logic errors.
 *
 * @see \Token27\NexusAI\Exception\NexusException
 */
class WorkflowException extends \RuntimeException
{
}
