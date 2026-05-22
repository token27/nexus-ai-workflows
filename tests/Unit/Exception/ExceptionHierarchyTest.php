<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Exception;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Exception\GuardRejectedException;
use Token27\NexusAI\Workflows\Exception\InvalidTransitionException;
use Token27\NexusAI\Workflows\Exception\WorkflowException;
use Token27\NexusAI\Workflows\Exception\WorkflowNotFoundException;

final class ExceptionHierarchyTest extends TestCase
{
    public function test_all_extend_workflow_exception(): void
    {
        $this->assertInstanceOf(WorkflowException::class, new GuardRejectedException('g', 'a', 'b'));
        $this->assertInstanceOf(WorkflowException::class, InvalidTransitionException::invalidReference('a', 'b'));
        $this->assertInstanceOf(WorkflowException::class, WorkflowNotFoundException::byName('x'));
    }

    public function test_all_extend_runtime_exception(): void
    {
        $this->assertInstanceOf(\RuntimeException::class, new GuardRejectedException('g', 'a', 'b'));
        $this->assertInstanceOf(\RuntimeException::class, InvalidTransitionException::duplicate('a', 'b'));
        $this->assertInstanceOf(\RuntimeException::class, WorkflowNotFoundException::byName('x'));
    }

    public function test_guard_rejected_carries_context(): void
    {
        $e = new GuardRejectedException('quality_check', 'review', 'publish');

        $this->assertSame('quality_check', $e->guardName);
        $this->assertSame('review', $e->transitionFrom);
        $this->assertSame('publish', $e->transitionTo);
        $this->assertStringContainsString('quality_check', $e->getMessage());
        $this->assertStringContainsString('review', $e->getMessage());
        $this->assertStringContainsString('publish', $e->getMessage());
    }

    public function test_invalid_transition_factory_messages(): void
    {
        $e1 = InvalidTransitionException::invalidReference('a', 'b');
        $this->assertStringContainsString("'a'", $e1->getMessage());
        $this->assertStringContainsString("'b'", $e1->getMessage());

        $e2 = InvalidTransitionException::duplicate('x', 'y');
        $this->assertStringContainsString('Duplicate', $e2->getMessage());
    }

    public function test_workflow_not_found_lists_available(): void
    {
        $e1 = WorkflowNotFoundException::byName('missing');
        $this->assertStringContainsString('missing', $e1->getMessage());
        $this->assertStringNotContainsString('Available', $e1->getMessage());

        $e2 = WorkflowNotFoundException::byName('missing', ['wf1', 'wf2']);
        $this->assertStringContainsString('Available', $e2->getMessage());
        $this->assertStringContainsString('wf1', $e2->getMessage());
        $this->assertStringContainsString('wf2', $e2->getMessage());
    }
}
