<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Node;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Driver\Fake\FakeDriver;
use Token27\NexusAI\Enum\FinishReason;
use Token27\NexusAI\Response\TextResponse;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Node\AINode;

final class AINodeTest extends TestCase
{
    private function fakeDriverWithText(string $text): FakeDriver
    {
        $driver = new FakeDriver();
        $driver->willReturn(new TextResponse(
            text: $text,
            finishReason: FinishReason::Stop,
        ));

        return $driver;
    }

    public function test_text_response_stored_in_context(): void
    {
        $driver = $this->fakeDriverWithText('AI says hello');
        $ctx = WorkflowContext::from(['_driver' => $driver, 'topic' => 'PHP']);

        $node = new AINode(
            provider: 'openai',
            model: 'gpt-4o',
            prompt: 'Tell me about {{ topic }}',
            outputKey: 'ai_output',
        );

        $result = $node->execute($ctx);

        $this->assertTrue($result->success);
        $this->assertSame('AI says hello', $result->context->get('ai_output'));
        $this->assertGreaterThan(0, $result->elapsedMs);
    }

    public function test_template_resolution(): void
    {
        $driver = $this->fakeDriverWithText('resolved');
        $ctx = WorkflowContext::from([
            '_driver' => $driver,
            'name' => 'World',
        ]);

        $node = new AINode(
            provider: 'openai',
            model: 'gpt-4o',
            prompt: 'Hello {{ name }}!',
        );

        $result = $node->execute($ctx);
        $this->assertTrue($result->success);
        $driver->assertPromptContains('Hello World!');
    }

    public function test_failure_when_no_driver(): void
    {
        $node = new AINode(
            provider: 'openai',
            model: 'gpt-4o',
            prompt: 'Hello',
        );

        $result = $node->execute(WorkflowContext::empty());

        $this->assertFalse($result->success);
        $this->assertStringContainsString('No driver available', $result->error);
    }

    public function test_metadata_includes_provider_and_model(): void
    {
        $driver = $this->fakeDriverWithText('ok');
        $ctx = WorkflowContext::from(['_driver' => $driver]);

        $node = new AINode(provider: 'anthropic', model: 'claude-3', prompt: 'Hi');
        $result = $node->execute($ctx);

        $this->assertSame('anthropic', $result->metadata['provider']);
        $this->assertSame('claude-3', $result->metadata['model']);
    }

    public function test_get_type_returns_ai(): void
    {
        $node = new AINode(provider: 'openai', model: 'gpt-4o', prompt: 'Hi');
        $this->assertSame(NodeType::AI, $node->getType());
    }
}
