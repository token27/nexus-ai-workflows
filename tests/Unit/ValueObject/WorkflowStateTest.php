<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\ValueObject;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Enum\WorkflowStatus;
use Token27\NexusAI\Workflows\ValueObject\WorkflowState;

final class WorkflowStateTest extends TestCase
{
    public function test_initial_state(): void
    {
        $state = WorkflowState::initial('start');

        $this->assertSame(WorkflowStatus::Pending, $state->status);
        $this->assertSame('start', $state->currentNode);
        $this->assertGreaterThan(0, $state->startedAt);
    }

    public function test_progressing(): void
    {
        $state = WorkflowState::initial('start');
        $next = $state->progressing('next_step');

        $this->assertSame(WorkflowStatus::Running, $next->status);
        $this->assertSame('next_step', $next->currentNode);
        $this->assertSame(1, $next->stepCount);
    }

    public function test_completed(): void
    {
        $state = WorkflowState::initial('start');
        $completed = $state->completed();

        $this->assertSame(WorkflowStatus::Completed, $completed->status);
        $this->assertNotNull($completed->completedAt);
    }

    public function test_failed(): void
    {
        $state = WorkflowState::initial('start');
        $failed = $state->failed();

        $this->assertSame(WorkflowStatus::Failed, $failed->status);
        $this->assertNotNull($failed->completedAt);
    }

    public function test_suspended(): void
    {
        $state = WorkflowState::initial('start');
        $suspended = $state->suspended();

        $this->assertSame(WorkflowStatus::Suspended, $suspended->status);
    }

    public function test_elapsed_ms(): void
    {
        $state = WorkflowState::initial('start');
        usleep(10000);
        $elapsed = $state->elapsedMs();

        $this->assertGreaterThan(0, $elapsed);
    }

    public function test_immutability(): void
    {
        $state = WorkflowState::initial('start');
        $progressing = $state->progressing('next');

        $this->assertSame(WorkflowStatus::Pending, $state->status);
        $this->assertSame('start', $state->currentNode);
        $this->assertSame(WorkflowStatus::Running, $progressing->status);
        $this->assertSame('next', $progressing->currentNode);
    }
}
