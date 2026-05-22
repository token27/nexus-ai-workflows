<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Node;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Node\WaitNode;

final class WaitNodeTest extends TestCase
{
    public function test_suspends_when_signal_key_absent(): void
    {
        $node = new WaitNode(signalKey: 'approval');
        $result = $node->execute(WorkflowContext::empty());

        $this->assertTrue($result->success);
        $this->assertTrue($result->metadata['_suspend']);
        $this->assertSame('approval', $result->metadata['signalKey']);
    }

    public function test_resumes_when_signal_key_present(): void
    {
        $node = new WaitNode(signalKey: 'approval');
        $ctx = WorkflowContext::from(['approval' => 'approved']);
        $result = $node->execute($ctx);

        $this->assertTrue($result->success);
        $this->assertTrue($result->metadata['resumed']);
        $this->assertArrayNotHasKey('_suspend', $result->metadata);
    }

    public function test_timeout_is_stored_in_metadata(): void
    {
        $node = new WaitNode(signalKey: 'sig', timeoutSeconds: 300);
        $result = $node->execute(WorkflowContext::empty());

        $this->assertSame(300, $result->metadata['timeoutSeconds']);
    }

    public function test_default_signal_key(): void
    {
        $node = new WaitNode();
        $result = $node->execute(WorkflowContext::empty());

        $this->assertSame('_resume_signal', $result->metadata['signalKey']);
    }

    public function test_get_type_returns_wait(): void
    {
        $node = new WaitNode();
        $this->assertSame(NodeType::Wait, $node->getType());
    }
}
