<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Engine;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\Workflow;
use Token27\NexusAI\Workflows\Engine\WorkflowRegistry;
use Token27\NexusAI\Workflows\Exception\WorkflowException;

final class WorkflowRegistryTest extends TestCase
{
    public function test_register_and_get(): void
    {
        $registry = new WorkflowRegistry();
        $workflow = new Workflow(
            name: 'test',
            description: 'test',
            nodes: [],
            transitions: [],
            entryNode: 'start',
        );

        $registry->register($workflow);

        $this->assertTrue($registry->has('test'));
        $this->assertSame($workflow, $registry->get('test'));
    }

    public function test_unregister(): void
    {
        $registry = new WorkflowRegistry();
        $workflow = new Workflow(
            name: 'test',
            description: null,
            nodes: [],
            transitions: [],
            entryNode: 'start',
        );

        $registry->register($workflow);
        $this->assertTrue($registry->has('test'));

        $registry->unregister('test');
        $this->assertFalse($registry->has('test'));
    }

    public function test_duplicate_throws(): void
    {
        $registry = new WorkflowRegistry();
        $workflow = new Workflow(
            name: 'test',
            description: null,
            nodes: [],
            transitions: [],
            entryNode: 'start',
        );

        $registry->register($workflow);

        $this->expectException(WorkflowException::class);
        $registry->register($workflow);
    }

    public function test_get_unknown_throws(): void
    {
        $registry = new WorkflowRegistry();

        $this->expectException(WorkflowException::class);
        $registry->get('nonexistent');
    }
}
