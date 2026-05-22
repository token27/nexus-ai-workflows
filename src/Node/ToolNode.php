<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Token27\NexusAI\Contract\ToolInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Executes a nexus-ai tool within the workflow.
 *
 * Reads tool arguments from a context key, calls ToolInterface::execute(),
 * and stores the result string in another context key.
 */
final class ToolNode extends AbstractNode
{
    /**
     * @param ToolInterface $tool The nexus-ai tool to execute.
     * @param string $inputKey Context key containing the arguments array.
     * @param string $outputKey Context key where the result string is stored.
     * @param string|null $description Human-readable description.
     */
    public function __construct(
        private readonly ToolInterface $tool,
        private readonly string $inputKey = 'tool_input',
        private readonly string $outputKey = 'tool_output',
        ?string $description = null,
    ) {
        parent::__construct($description);
    }

    public function execute(WorkflowContextInterface $context): StepResult
    {
        $start = microtime(true);

        try {
            $arguments = $context->get($this->inputKey, []);

            if (!is_array($arguments)) {
                throw new \InvalidArgumentException(
                    "ToolNode '{$this->inputKey}' must contain an array of arguments.",
                );
            }

            $result = $this->tool->execute($arguments);
            $newContext = $context->with($this->outputKey, $result);
            $elapsed = (microtime(true) - $start) * 1000;

            return StepResult::success(
                context: $newContext,
                elapsedMs: $elapsed,
                metadata: [
                    'toolName' => $this->tool->getName(),
                    'inputKey' => $this->inputKey,
                    'outputKey' => $this->outputKey,
                ],
            );
        } catch (\Throwable $e) {
            $elapsed = (microtime(true) - $start) * 1000;

            return StepResult::failure(
                context: $context,
                error: $e->getMessage(),
                elapsedMs: $elapsed,
                metadata: [
                    'toolName' => $this->tool->getName(),
                ],
            );
        }
    }

    public function getType(): NodeType
    {
        return NodeType::Tool;
    }
}
