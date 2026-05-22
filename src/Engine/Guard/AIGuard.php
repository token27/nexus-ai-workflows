<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Engine\Guard;

use Token27\NexusAI\Contract\DriverInterface;
use Token27\NexusAI\Driver\DriverRegistry;
use Token27\NexusAI\Message\UserMessage;
use Token27\NexusAI\Request\TextRequest;
use Token27\NexusAI\Workflows\Contract\GuardInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;

/**
 * A guard that consults an LLM to decide whether a transition should occur.
 *
 * This is the most unique feature of the workflow engine — it allows
 * AI-driven routing decisions within the graph. The LLM is asked a
 * yes/no question, and the response determines the guard outcome.
 *
 * The driver is resolved from the workflow context, which is injected
 * by the WorkflowRunner at execution time — same pattern as AINode.
 *
 * Usage:
 *   new AIGuard(
 *       name: 'quality_check',
 *       provider: 'openai',
 *       model: 'gpt-4o',
 *       prompt: 'Is the following article of sufficient quality? {{ output }}',
 *   )
 *
 * @see \Token27\NexusAI\Workflows\Node\AINode — same driver resolution pattern.
 */
final readonly class AIGuard implements GuardInterface
{
    /**
     * @param string $name Human-readable name for debugging.
     * @param string $provider Provider key (e.g., 'openai', 'anthropic').
     * @param string $model Model identifier (e.g., 'gpt-4o').
     * @param string $prompt Prompt with optional {{ variable }} templates.
     * @param string|null $systemPrompt Optional system instruction prepended to the guard question.
     */
    public function __construct(
        private string $name,
        private string $provider,
        private string $model,
        private string $prompt,
        private ?string $systemPrompt = null,
    ) {
    }

    public function evaluate(WorkflowContextInterface $context): bool
    {
        try {
            $resolvedPrompt = $this->resolveTemplate($this->prompt, $context);
            $driver = $this->resolveDriver($context);

            $systemInstruction = "You are a decision evaluator. Answer ONLY with 'yes' or 'no'. Do not explain.";
            if ($this->systemPrompt !== null) {
                $systemInstruction .= "\n\n" . $this->resolveTemplate($this->systemPrompt, $context);
            }

            $request = new TextRequest(
                provider: $this->provider,
                model: $this->model,
                messages: [new UserMessage($resolvedPrompt)],
                systemPrompt: $systemInstruction,
                maxTokens: 10,
            );

            $response = $driver->text($request);
            $answer = strtolower(trim($response->text));

            return str_contains($answer, 'yes');
        } catch (\Throwable) {
            // Guards are fail-safe: if the LLM call fails, the guard rejects
            // the transition. This prevents broken LLM connections from
            // causing unexpected routing in the workflow.
            return false;
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Resolves {{ variable }} template placeholders using context data.
     *
     * Same pattern as AINode::resolveTemplate().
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
     * Resolves the nexus-ai driver from the workflow context.
     *
     * Same resolution strategy as AINode::resolveDriver():
     * 1. Try direct driver injection (_driver key)
     * 2. Try registry-based resolution (_driver_registry key)
     *
     * @throws \RuntimeException If no driver is available.
     */
    private function resolveDriver(WorkflowContextInterface $context): DriverInterface
    {
        // Try direct driver injection first (FakeWorkflowRunner sets this)
        if ($context->has('_driver')) {
            $driver = $context->get('_driver');
            if ($driver instanceof DriverInterface) {
                return $driver;
            }
        }

        // Try registry-based resolution (WorkflowRunner sets this)
        if ($context->has('_driver_registry')) {
            $registry = $context->get('_driver_registry');
            if ($registry instanceof DriverRegistry) {
                return $registry->resolve($this->provider);
            }
        }

        throw new \RuntimeException(
            "No driver available for AIGuard '{$this->name}'. The WorkflowRunner must inject a DriverInterface or DriverRegistry into the context.",
        );
    }
}
