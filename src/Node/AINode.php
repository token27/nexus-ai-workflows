<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Node;

use Token27\NexusAI\Contract\DriverInterface;
use Token27\NexusAI\Message\UserMessage;
use Token27\NexusAI\Request\StructuredRequest;
use Token27\NexusAI\Request\TextRequest;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Exception\StepExecutionException;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

/**
 * Calls an LLM via nexus-ai for text completion or structured output.
 *
 * This is the most important node — it makes the workflow AI-native.
 * Supports template variable resolution in prompts (e.g., {{ topic }})
 * and can produce either plain text or typed DTOs via structured output.
 *
 * The driver is resolved by the WorkflowRunner and injected at execution time.
 * If no driver is available, the runner passes it through the context metadata.
 */
final class AINode extends AbstractNode
{
    /**
     * @param string $provider Provider key (e.g., 'openai', 'anthropic').
     * @param string $model Model identifier (e.g., 'gpt-4o').
     * @param string $prompt The prompt text with optional {{ variable }} templates.
     * @param string|null $systemPrompt Optional system instruction.
     * @param string|null $outputClass FQCN of a DTO class for structured output. If set, uses asStructured().
     * @param float|null $temperature LLM temperature (0.0-2.0).
     * @param int|null $maxTokens Maximum output tokens.
     * @param string $outputKey Key in the context where the response is stored.
     * @param string|null $description Human-readable description.
     */
    public function __construct(
        private readonly string $provider,
        private readonly string $model,
        private readonly string $prompt,
        private readonly ?string $systemPrompt = null,
        private readonly ?string $outputClass = null,
        private readonly ?float $temperature = null,
        private readonly ?int $maxTokens = null,
        private readonly string $outputKey = 'output',
        ?string $description = null,
    ) {
        parent::__construct($description);
    }

    public function execute(WorkflowContextInterface $context): StepResult
    {
        $start = microtime(true);

        try {
            // Resolve template variables {{ key }} from context
            $resolvedPrompt = $this->resolveTemplate($this->prompt, $context);
            $resolvedSystem = $this->systemPrompt !== null
                ? $this->resolveTemplate($this->systemPrompt, $context)
                : null;

            // Get the driver from context (set by the runner)
            $driver = $this->resolveDriver($context);

            if ($this->outputClass !== null && class_exists($this->outputClass)) {
                // Structured output
                $request = new StructuredRequest(
                    provider: $this->provider,
                    model: $this->model,
                    outputClass: $this->outputClass,
                    messages: [new UserMessage($resolvedPrompt)],
                    systemPrompt: $resolvedSystem,
                    temperature: $this->temperature,
                    maxTokens: $this->maxTokens,
                );

                $response = $driver->structured($request);
                $newContext = $context->with($this->outputKey, $response->object);
            } else {
                // Plain text
                $request = new TextRequest(
                    provider: $this->provider,
                    model: $this->model,
                    messages: [new UserMessage($resolvedPrompt)],
                    systemPrompt: $resolvedSystem,
                    temperature: $this->temperature,
                    maxTokens: $this->maxTokens,
                );

                $response = $driver->text($request);
                $newContext = $context->with($this->outputKey, $response->text);
            }

            $elapsed = (microtime(true) - $start) * 1000;

            return StepResult::success(
                context: $newContext,
                elapsedMs: $elapsed,
                metadata: [
                    'provider' => $this->provider,
                    'model' => $this->model,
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
                    'provider' => $this->provider,
                    'model' => $this->model,
                    'outputKey' => $this->outputKey,
                ],
            );
        }
    }

    public function getType(): NodeType
    {
        return NodeType::AI;
    }

    /**
     * Resolves {{ variable }} template placeholders using context data.
     */
    private function resolveTemplate(string $template, WorkflowContextInterface $context): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*(\w+)\s*\}\}/',
            function (array $matches) use ($context): string {
                return (string) $context->get($matches[1], $matches[0]);
            },
            $template,
        );
    }

    /**
     * Resolves the nexus-ai driver from the context.
     *
     * The runner stores the DriverInterface under '_driver' or '_driver_registry' in the context.
     *
     * @throws StepExecutionException If no driver is available.
     */
    private function resolveDriver(WorkflowContextInterface $context): DriverInterface
    {
        // Try direct driver injection first
        if ($context->has('_driver')) {
            $driver = $context->get('_driver');

            if ($driver instanceof DriverInterface) {
                return $driver;
            }
        }

        // Try registry-based resolution
        if ($context->has('_driver_registry')) {
            $registry = $context->get('_driver_registry');

            if ($registry instanceof \Token27\NexusAI\Driver\DriverRegistry) {
                return $registry->resolve($this->provider);
            }
        }

        throw new StepExecutionException(
            message: 'No driver available for AINode. The WorkflowRunner must inject a DriverInterface or DriverRegistry into the context.',
            nodeName: null,
            nodeType: NodeType::AI->value,
        );
    }
}
