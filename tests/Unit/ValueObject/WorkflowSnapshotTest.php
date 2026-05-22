<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\ValueObject;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;
use Token27\NexusAI\Workflows\ValueObject\WorkflowState;

final class WorkflowSnapshotTest extends TestCase
{
    public function test_to_array(): void
    {
        $state = WorkflowState::initial('entry');
        $snapshot = new WorkflowSnapshot(
            workflowName: 'test-workflow',
            state: $state,
            contextData: ['key' => 'value'],
            createdAt: 1234567890.123,
        );

        $array = $snapshot->toArray();

        $this->assertSame('test-workflow', $array['workflowName']);
        $this->assertSame('pending', $array['state']['status']);
        $this->assertSame('entry', $array['state']['currentNode']);
        $this->assertSame(['key' => 'value'], $array['contextData']);
        $this->assertSame(1234567890.123, $array['createdAt']);
    }
}
