<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Runner;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Persistence\InMemoryWorkflowStore;
use Token27\NexusAI\Workflows\Runner\FakeWorkflowRunner;
use Token27\NexusAI\Workflows\Runner\Middleware\PersistenceMiddleware;

final class FakeWorkflowRunnerTest extends TestCase
{
    public function test_will_return_text_configures_fake_driver(): void
    {
        $runner = new FakeWorkflowRunner();
        $runner->willReturnText('AI response');

        $workflow = WorkflowBuilder::named('test')
            ->addAINode('ai', 'openai', 'gpt-4o', 'Hello')
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());
        $runner->getFakeDriver()->assertRequestCount(1);
    }

    public function test_multiple_text_responses(): void
    {
        $runner = new FakeWorkflowRunner();
        $runner->willReturnText('Response 1', 'Response 2');

        $workflow = WorkflowBuilder::named('multi')
            ->addAINode('ai1', 'openai', 'gpt-4o', 'First')
            ->addAINode('ai2', 'openai', 'gpt-4o', 'Second', outputKey: 'out2')
            ->addTransition('ai1', 'ai2')
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());
        $runner->getFakeDriver()->assertRequestCount(2);
    }

    public function test_with_middleware(): void
    {
        $store = new InMemoryWorkflowStore();
        $runner = new FakeWorkflowRunner();
        $runner->withMiddleware(new PersistenceMiddleware($store, 'mw-test'));

        $workflow = WorkflowBuilder::named('mw-test')
            ->addActionNode('step', fn ($ctx) => $ctx->with('done', true))
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());
        $this->assertTrue($store->exists('mw-test'));
    }
}
