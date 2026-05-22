<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Engine;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\Guard;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;

final class GuardTest extends TestCase
{
    public function test_callback(): void
    {
        $guard = Guard::callback('test', fn ($ctx) => $ctx->get('flag') === true);
        $ctx = WorkflowContext::from(['flag' => true]);

        $this->assertTrue($guard->evaluate($ctx));
        $this->assertSame('test', $guard->getName());
    }

    public function test_callback_fails(): void
    {
        $guard = Guard::callback('test', fn ($ctx) => $ctx->get('flag') === true);
        $ctx = WorkflowContext::from(['flag' => false]);

        $this->assertFalse($guard->evaluate($ctx));
    }

    public function test_context_has(): void
    {
        $guard = Guard::contextHas('has_key', 'data');
        $ctx = WorkflowContext::from(['data' => 'value']);

        $this->assertTrue($guard->evaluate($ctx));

        $empty = WorkflowContext::empty();
        $this->assertFalse($guard->evaluate($empty));
    }

    public function test_context_equals(): void
    {
        $guard = Guard::contextEquals('equals', 'status', 'ready');
        $ctx = WorkflowContext::from(['status' => 'ready']);

        $this->assertTrue($guard->evaluate($ctx));

        $ctx2 = WorkflowContext::from(['status' => 'pending']);
        $this->assertFalse($guard->evaluate($ctx2));
    }

    public function test_all_and(): void
    {
        $guard = Guard::all(
            'both',
            Guard::contextHas('a', 'x'),
            Guard::contextHas('b', 'y'),
        );

        $ctx = WorkflowContext::from(['x' => 1, 'y' => 2]);
        $this->assertTrue($guard->evaluate($ctx));

        $ctx2 = WorkflowContext::from(['x' => 1]);
        $this->assertFalse($guard->evaluate($ctx2));
    }

    public function test_any_or(): void
    {
        $guard = Guard::any(
            'either',
            Guard::contextHas('a', 'x'),
            Guard::contextHas('b', 'y'),
        );

        $ctx = WorkflowContext::from(['x' => 1]);
        $this->assertTrue($guard->evaluate($ctx));

        $ctx2 = WorkflowContext::empty();
        $this->assertFalse($guard->evaluate($ctx2));
    }
}
