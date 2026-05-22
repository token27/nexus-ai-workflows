<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Engine;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\Guard;
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Exception\WorkflowException;

final class WorkflowBuilderTest extends TestCase
{
    public function test_builds_simple_workflow_without_errors(): void
    {
        $workflow = WorkflowBuilder::named('test')
            ->addActionNode('n1', fn ($ctx) => $ctx)
            ->addActionNode('n2', fn ($ctx) => $ctx)
            ->addTransition('n1', 'n2')
            ->build();

        $this->assertSame('test', $workflow->getName());
        $this->assertSame('n1', $workflow->getEntryNode());
        $this->assertTrue($workflow->hasNode('n1'));
        $this->assertTrue($workflow->hasNode('n2'));
        $this->assertCount(1, $workflow->getTransitions());
    }

    public function test_success_metric_fluent_api(): void
    {
        // Metric #1: This exact chain should build without errors
        $workflow = WorkflowBuilder::named('test')
            ->addAINode('n1', 'openai', 'gpt-4o', 'Hi')
            ->addActionNode('n2', fn ($ctx) => $ctx)
            ->addTransition('n1', 'n2')
            ->build();

        $this->assertSame('test', $workflow->getName());
        $this->assertSame('n1', $workflow->getEntryNode());
        $this->assertCount(2, $workflow->getNodes());
        $this->assertCount(1, $workflow->getTransitions());
    }

    public function test_with_description(): void
    {
        $workflow = WorkflowBuilder::named('test', 'A test workflow')
            ->addActionNode('step1', fn ($ctx) => $ctx)
            ->build();

        $this->assertSame('A test workflow', $workflow->getDescription());
    }

    public function test_duplicate_node_name_throws(): void
    {
        $builder = WorkflowBuilder::named('test')
            ->addActionNode('step1', fn ($ctx) => $ctx);

        $this->expectException(WorkflowException::class);
        $builder->addActionNode('step1', fn ($ctx) => $ctx);
    }

    public function test_transition_to_unknown_node_throws(): void
    {
        $builder = WorkflowBuilder::named('test')
            ->addActionNode('step1', fn ($ctx) => $ctx)
            ->addTransition('step1', 'nonexistent');

        $this->expectException(WorkflowException::class);
        $builder->build();
    }

    public function test_transition_from_unknown_node_throws(): void
    {
        $builder = WorkflowBuilder::named('test')
            ->addActionNode('step1', fn ($ctx) => $ctx)
            ->addTransition('nonexistent', 'step1');

        $this->expectException(WorkflowException::class);
        $builder->build();
    }

    public function test_no_nodes_throws_on_build(): void
    {
        $builder = WorkflowBuilder::named('empty');

        $this->expectException(WorkflowException::class);
        $builder->build();
    }

    public function test_adds_all_node_types(): void
    {
        $tool = new class () implements \Token27\NexusAI\Contract\ToolInterface {
            public function getName(): string
            {
                return 'test_tool';
            }

            public function getDescription(): string
            {
                return 'test';
            }

            public function getParameters(): array
            {
                return [];
            }

            public function execute(array $arguments): string
            {
                return 'ok';
            }
        };

        $subWorkflow = new \Token27\NexusAI\Workflows\Engine\Workflow(
            name: 'sub',
            description: null,
            nodes: [],
            transitions: [],
            entryNode: 's1',
        );

        $workflow = WorkflowBuilder::named('all-nodes')
            ->addActionNode('action', fn ($ctx) => $ctx)
            ->addAINode('ai', 'openai', 'gpt-4o', 'prompt')
            ->addToolNode('tool', $tool)
            ->addConditionNode('condition', fn ($ctx) => true, 'true_path', 'false_path')
            ->addLoopNode('loop', fn ($ctx) => $ctx, fn ($ctx) => true)
            ->addParallelNode('parallel', [])
            ->addWaitNode('wait', 'signal')
            ->addSubWorkflowNode('sub', $subWorkflow)
            ->build();

        $this->assertCount(8, $workflow->getNodes());
        $this->assertTrue($workflow->hasNode('action'));
        $this->assertTrue($workflow->hasNode('ai'));
        $this->assertTrue($workflow->hasNode('tool'));
        $this->assertTrue($workflow->hasNode('condition'));
        $this->assertTrue($workflow->hasNode('loop'));
        $this->assertTrue($workflow->hasNode('parallel'));
        $this->assertTrue($workflow->hasNode('wait'));
        $this->assertTrue($workflow->hasNode('sub'));
    }

    public function test_guarded_transitions(): void
    {
        $guard = Guard::contextHas('flag_guard', 'flag');
        $workflow = WorkflowBuilder::named('guarded')
            ->addActionNode('step1', fn ($ctx) => $ctx)
            ->addActionNode('step2', fn ($ctx) => $ctx)
            ->addGuardedTransition('step1', 'step2', $guard)
            ->build();

        $transitions = $workflow->getTransitionsFrom('step1');
        $this->assertCount(1, $transitions);
        $this->assertCount(1, $transitions[0]->getGuards());
        $this->assertSame('flag_guard', $transitions[0]->getGuards()[0]->getName());
    }
}
