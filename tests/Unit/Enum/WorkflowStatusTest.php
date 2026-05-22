<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Enum;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Enum\TransitionMode;
use Token27\NexusAI\Workflows\Enum\WorkflowStatus;

final class WorkflowStatusTest extends TestCase
{
    public function test_is_terminal(): void
    {
        $this->assertTrue(WorkflowStatus::Completed->isTerminal());
        $this->assertTrue(WorkflowStatus::Failed->isTerminal());
        $this->assertFalse(WorkflowStatus::Pending->isTerminal());
        $this->assertFalse(WorkflowStatus::Running->isTerminal());
        $this->assertFalse(WorkflowStatus::Suspended->isTerminal());
    }

    public function test_is_resumable(): void
    {
        $this->assertTrue(WorkflowStatus::Suspended->isResumable());
        $this->assertFalse(WorkflowStatus::Completed->isResumable());
        $this->assertFalse(WorkflowStatus::Failed->isResumable());
        $this->assertFalse(WorkflowStatus::Pending->isResumable());
        $this->assertFalse(WorkflowStatus::Running->isResumable());
    }

    public function test_node_type_values(): void
    {
        $this->assertSame('action', NodeType::Action->value);
        $this->assertSame('ai', NodeType::AI->value);
        $this->assertSame('tool', NodeType::Tool->value);
        $this->assertSame('condition', NodeType::Condition->value);
        $this->assertSame('loop', NodeType::Loop->value);
        $this->assertSame('parallel', NodeType::Parallel->value);
        $this->assertSame('wait', NodeType::Wait->value);
        $this->assertSame('sub_workflow', NodeType::SubWorkflow->value);
    }

    public function test_transition_mode_values(): void
    {
        $this->assertSame('priority', TransitionMode::Priority->value);
        $this->assertSame('first_match', TransitionMode::FirstMatch->value);
        $this->assertSame('all', TransitionMode::All->value);
    }
}
