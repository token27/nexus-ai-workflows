<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Engine\Guard;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\Guard\ExpressionGuard;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;

final class ExpressionGuardTest extends TestCase
{
    public function test_equals_loose(): void
    {
        $guard = new ExpressionGuard('test', 'val', '==', 42);
        $ctx = WorkflowContext::from(['val' => '42']);

        $this->assertTrue($guard->evaluate($ctx));
    }

    public function test_equals_strict(): void
    {
        $guard = new ExpressionGuard('test', 'val', '===', 42);
        $ctx = WorkflowContext::from(['val' => 42]);
        $this->assertTrue($guard->evaluate($ctx));

        $ctx2 = WorkflowContext::from(['val' => '42']);
        $this->assertFalse($guard->evaluate($ctx2));
    }

    public function test_not_equals(): void
    {
        $guard = new ExpressionGuard('test', 'val', '!=', 'draft');
        $ctx = WorkflowContext::from(['val' => 'published']);
        $this->assertTrue($guard->evaluate($ctx));
    }

    public function test_not_equals_strict(): void
    {
        $guard = new ExpressionGuard('test', 'val', '!==', 42);
        $ctx = WorkflowContext::from(['val' => '42']);
        $this->assertTrue($guard->evaluate($ctx));
    }

    public function test_greater_than(): void
    {
        $guard = new ExpressionGuard('test', 'count', '>', 10);
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['count' => 15])));
        $this->assertFalse($guard->evaluate(WorkflowContext::from(['count' => 5])));
    }

    public function test_less_than(): void
    {
        $guard = new ExpressionGuard('test', 'count', '<', 10);
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['count' => 5])));
        $this->assertFalse($guard->evaluate(WorkflowContext::from(['count' => 15])));
    }

    public function test_greater_than_or_equal(): void
    {
        $guard = new ExpressionGuard('test', 'val', '>=', 10);
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['val' => 10])));
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['val' => 11])));
        $this->assertFalse($guard->evaluate(WorkflowContext::from(['val' => 9])));
    }

    public function test_less_than_or_equal(): void
    {
        $guard = new ExpressionGuard('test', 'val', '<=', 10);
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['val' => 10])));
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['val' => 9])));
        $this->assertFalse($guard->evaluate(WorkflowContext::from(['val' => 11])));
    }

    public function test_in(): void
    {
        $guard = new ExpressionGuard('test', 'role', 'in', ['admin', 'editor']);
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['role' => 'admin'])));
        $this->assertFalse($guard->evaluate(WorkflowContext::from(['role' => 'viewer'])));
    }

    public function test_not_in(): void
    {
        $guard = new ExpressionGuard('test', 'status', 'not_in', ['deleted', 'banned']);
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['status' => 'active'])));
        $this->assertFalse($guard->evaluate(WorkflowContext::from(['status' => 'deleted'])));
    }

    public function test_matches_regex(): void
    {
        $guard = new ExpressionGuard('test', 'email', 'matches', '/^[^@]+@[^@]+$/');
        $this->assertTrue($guard->evaluate(WorkflowContext::from(['email' => 'user@example.com'])));
        $this->assertFalse($guard->evaluate(WorkflowContext::from(['email' => 'invalid'])));
    }

    public function test_unknown_operator_returns_false(): void
    {
        $guard = new ExpressionGuard('test', 'val', 'unknown_op', 42);
        $this->assertFalse($guard->evaluate(WorkflowContext::from(['val' => 42])));
    }

    public function test_get_name(): void
    {
        $guard = new ExpressionGuard('my_guard', 'key', '==', 1);
        $this->assertSame('my_guard', $guard->getName());
    }

    public function test_missing_context_key_is_null(): void
    {
        $guard = new ExpressionGuard('test', 'missing', '===', null);
        $this->assertTrue($guard->evaluate(WorkflowContext::empty()));
    }
}
