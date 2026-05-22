<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Node;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Node\ActionNode;

final class ActionNodeTest extends TestCase
{
    public function test_execute_returns_success_with_updated_context(): void
    {
        $node = new ActionNode(fn ($ctx) => $ctx->with('result', 'done'));
        $result = $node->execute(WorkflowContext::empty());

        $this->assertTrue($result->success);
        $this->assertSame('done', $result->context->get('result'));
        $this->assertGreaterThan(0, $result->elapsedMs);
    }

    public function test_execute_catches_exception_and_returns_failure(): void
    {
        $node = new ActionNode(fn ($ctx) => throw new \RuntimeException('Boom'));
        $result = $node->execute(WorkflowContext::empty());

        $this->assertFalse($result->success);
        $this->assertSame('Boom', $result->error);
    }

    public function test_get_type_returns_action(): void
    {
        $node = new ActionNode(fn ($ctx) => $ctx);
        $this->assertSame(NodeType::Action, $node->getType());
    }

    public function test_context_passthrough(): void
    {
        $node = new ActionNode(fn ($ctx) => $ctx->with('added', true));
        $ctx = WorkflowContext::from(['existing' => 'value']);
        $result = $node->execute($ctx);

        $this->assertTrue($result->success);
        $this->assertSame('value', $result->context->get('existing'));
        $this->assertTrue($result->context->get('added'));
    }
}
