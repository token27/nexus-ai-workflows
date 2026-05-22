<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Node;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Node\LoopNode;

final class LoopNodeTest extends TestCase
{
    public function test_iterates_until_exit_condition(): void
    {
        $iterations = 0;
        $node = new LoopNode(
            body: function ($ctx) use (&$iterations) {
                $iterations++;
                return $ctx->with('count', $iterations);
            },
            exitCondition: fn ($ctx) => $ctx->get('count') >= 3,
            maxIterations: 100,
        );

        $result = $node->execute(WorkflowContext::empty());

        $this->assertTrue($result->success);
        // Body was called 3 times (count went 1, 2, 3)
        $this->assertSame(3, $iterations);
        // LoopNode's $i is 0-indexed: 0, 1, 2 → break at 2
        $this->assertSame(2, $result->metadata['iterations']);
        $this->assertFalse($result->metadata['reachedMax']);
    }

    public function test_respects_max_iterations(): void
    {
        $node = new LoopNode(
            body: fn ($ctx) => $ctx,
            exitCondition: fn ($ctx) => false, // never exits
            maxIterations: 5,
        );

        $result = $node->execute(WorkflowContext::empty());

        $this->assertTrue($result->success);
        $this->assertSame(5, $result->metadata['iterations']);
        $this->assertTrue($result->metadata['reachedMax']);
    }

    public function test_exception_in_body_returns_failure(): void
    {
        $node = new LoopNode(
            body: fn ($ctx) => throw new \RuntimeException('Loop error'),
            exitCondition: fn ($ctx) => true,
            maxIterations: 10,
        );

        $result = $node->execute(WorkflowContext::empty());
        $this->assertFalse($result->success);
        $this->assertSame('Loop error', $result->error);
    }

    public function test_stores_loop_iterations_in_context(): void
    {
        $node = new LoopNode(
            body: fn ($ctx) => $ctx->with('x', ($ctx->get('x', 0)) + 1),
            exitCondition: fn ($ctx) => $ctx->get('x') >= 2,
            maxIterations: 100,
        );

        $result = $node->execute(WorkflowContext::empty());
        // 2 body calls: x=1 (no exit), x=2 (exit). $i breaks at 1.
        $this->assertSame(1, $result->context->get('_loop_iterations'));
    }

    public function test_get_type_returns_loop(): void
    {
        $node = new LoopNode(fn ($ctx) => $ctx, fn ($ctx) => true);
        $this->assertSame(NodeType::Loop, $node->getType());
    }
}
