<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Engine;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;

final class WorkflowContextTest extends TestCase
{
    public function test_empty(): void
    {
        $ctx = WorkflowContext::empty();
        $this->assertSame([], $ctx->all());
    }

    public function test_from(): void
    {
        $ctx = WorkflowContext::from(['a' => 1, 'b' => 2]);
        $this->assertSame(1, $ctx->get('a'));
        $this->assertSame(2, $ctx->get('b'));
    }

    public function test_get_default(): void
    {
        $ctx = WorkflowContext::empty();
        $this->assertNull($ctx->get('missing'));
        $this->assertSame('default', $ctx->get('missing', 'default'));
    }

    public function test_has(): void
    {
        $ctx = WorkflowContext::from(['a' => 1]);
        $this->assertTrue($ctx->has('a'));
        $this->assertFalse($ctx->has('b'));
    }

    public function test_with_immutability(): void
    {
        $ctx1 = WorkflowContext::from(['a' => 1]);
        $ctx2 = $ctx1->with('b', 2);

        $this->assertSame(['a' => 1], $ctx1->all());
        $this->assertFalse($ctx1->has('b'));
        $this->assertSame(['a' => 1, 'b' => 2], $ctx2->all());
        $this->assertSame(2, $ctx2->get('b'));
    }

    public function test_without(): void
    {
        $ctx1 = WorkflowContext::from(['a' => 1, 'b' => 2]);
        $ctx2 = $ctx1->without('a');

        $this->assertSame(['b' => 2], $ctx2->all());
        $this->assertFalse($ctx2->has('a'));
        $this->assertTrue($ctx1->has('a'));
    }

    public function test_merge(): void
    {
        $ctx1 = WorkflowContext::from(['a' => 1]);
        $ctx2 = $ctx1->merge(['b' => 2, 'a' => 99]);

        $this->assertSame(['a' => 1], $ctx1->all());
        $this->assertSame(['a' => 99, 'b' => 2], $ctx2->all());
    }
}
