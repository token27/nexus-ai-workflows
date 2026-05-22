<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Observability;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Observability\Event\StepStarted;
use Token27\NexusAI\Workflows\Observability\Event\WorkflowEventInterface;

final class StepStartedTest extends TestCase
{
    public function test_implements_workflow_event_interface(): void
    {
        $event = new StepStarted(
            workflowName: 'test-wf',
            timestamp: 1000.0,
            nodeName: 'step1',
            nodeType: NodeType::Action,
        );

        $this->assertInstanceOf(WorkflowEventInterface::class, $event);
    }

    public function test_getters_return_constructor_values(): void
    {
        $event = new StepStarted(
            workflowName: 'my-workflow',
            timestamp: 1234.5678,
            nodeName: 'ai_step',
            nodeType: NodeType::AI,
        );

        $this->assertSame('my-workflow', $event->getWorkflowName());
        $this->assertSame(1234.5678, $event->getTimestamp());
        $this->assertSame('ai_step', $event->nodeName);
        $this->assertSame(NodeType::AI, $event->nodeType);
    }

    public function test_readonly_properties(): void
    {
        $event = new StepStarted(
            workflowName: 'wf',
            timestamp: 0.0,
            nodeName: 'n',
            nodeType: NodeType::Tool,
        );

        $this->assertSame('wf', $event->workflowName);
        $this->assertSame('n', $event->nodeName);
        $this->assertSame(NodeType::Tool, $event->nodeType);
    }
}
