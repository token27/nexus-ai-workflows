<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Runner;

use Token27\NexusAI\Driver\DriverRegistry;
use Token27\NexusAI\Driver\Fake\FakeDriver;
use Token27\NexusAI\Observability\EventBus;
use Token27\NexusAI\Response\StructuredResponse;
use Token27\NexusAI\Response\TextResponse;
use Token27\NexusAI\Workflows\Contract\WorkflowContextInterface;
use Token27\NexusAI\Workflows\Contract\WorkflowInterface;
use Token27\NexusAI\Workflows\Engine\TransitionEvaluator;

/**
 * Testing runner that simulates workflow execution without real HTTP calls.
 *
 * Wraps a FakeDriver for AI node responses and provides assertion
 * methods for verifying workflow behavior in tests.
 *
 * Inspired by nexus-ai's FakeDriver pattern:
 * - Pre-configure responses via willReturnText()
 * - Execute workflows without network I/O
 * - Assert on recorded requests
 *
 * Usage:
 *   $fake = new FakeWorkflowRunner();
 *   $fake->willReturnText('Hello from AI!', 'Hello again!');
 *
 *   $result = $fake->run($workflow, $context);
 *   $fake->getFakeDriver()->assertRequestCount(2);
 *   $fake->getFakeDriver()->assertPromptContains('Hello');
 */
final class FakeWorkflowRunner extends WorkflowRunner
{
    /**
     * @var FakeDriver The fake driver for simulating AI responses.
     */
    private FakeDriver $fakeDriver;

    /**
     * @param TransitionEvaluator|null $evaluator Transition evaluator.
     * @param EventBus|null $eventBus Optional EventBus.
     */
    public function __construct(
        ?TransitionEvaluator $evaluator = null,
        ?EventBus $eventBus = null,
    ) {
        $this->fakeDriver = new FakeDriver();

        // Create a DriverRegistry and register the fake driver for all providers
        $registry = new DriverRegistry();
        $registry->register('openai', fn () => $this->fakeDriver);
        $registry->register('anthropic', fn () => $this->fakeDriver);
        $registry->register('gemini', fn () => $this->fakeDriver);
        $registry->register('deepseek', fn () => $this->fakeDriver);
        $registry->register('ollama', fn () => $this->fakeDriver);

        // Groq, Mistral, XAI, Perplexity
        foreach (['groq', 'mistral', 'xai', 'perplexity'] as $provider) {
            $registry->register($provider, fn () => $this->fakeDriver);
        }

        parent::__construct($registry, $evaluator, $eventBus);
    }

    /**
     * Enqueues TextResponse objects to be returned by AI nodes.
     *
     * @param string ...$texts Text strings for successive AI calls.
     * @return $this
     */
    public function willReturnText(string ...$texts): self
    {
        foreach ($texts as $text) {
            $this->fakeDriver->willReturn(new TextResponse(
                text: $text,
                finishReason: \Token27\NexusAI\Enum\FinishReason::Stop,
            ));
        }

        return $this;
    }

    /**
     * Enqueues StructuredResponse objects for a specific model.
     *
     * @param string $model Model identifier.
     * @param object ...$objects DTO objects to return.
     * @return $this
     */
    public function willReturnForModel(string $model, object ...$objects): self
    {
        foreach ($objects as $object) {
            $this->fakeDriver->willReturnForModel($model, new StructuredResponse(
                object: $object,
                text: '',
                finishReason: \Token27\NexusAI\Enum\FinishReason::Stop,
            ));
        }

        return $this;
    }

    /**
     * Returns the underlying FakeDriver for assertions.
     *
     * Use this to verify:
     *   $fake->getFakeDriver()->assertRequestCount(3);
     *   $fake->getFakeDriver()->assertPromptContains('expected text');
     *   $fake->getFakeDriver()->assertUsedModel('gpt-4o');
     */
    public function getFakeDriver(): FakeDriver
    {
        return $this->fakeDriver;
    }

    /**
     * Injects the FakeDriver directly into the context so AINode can
     * resolve it without needing HTTP dependencies on the DriverRegistry.
     */
    protected function injectDependencies(
        WorkflowInterface $workflow,
        WorkflowContextInterface $context,
    ): WorkflowContextInterface {
        $context = parent::injectDependencies($workflow, $context);

        return $context->with('_driver', $this->fakeDriver);
    }
}
