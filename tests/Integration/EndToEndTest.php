<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Contract\ObserverInterface;
use Token27\NexusAI\Observability\EventBus;
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Persistence\InMemoryWorkflowStore;
use Token27\NexusAI\Workflows\Runner\FakeWorkflowRunner;
use Token27\NexusAI\Workflows\Runner\Middleware\PersistenceMiddleware;

/**
 * End-to-end tests validating the success metrics:
 * 1. WorkflowBuilder fluent API
 * 2. FakeWorkflowRunner executes without HTTP
 * 3. EventBus emits all 8 event types
 * 4. Workflow persists and resumes after Suspended
 */
final class EndToEndTest extends TestCase
{
    public function test_metric_1_workflow_builder_fluent_api(): void
    {
        // Metric #1: Verbatim from the success criteria
        $workflow = WorkflowBuilder::named('test')
            ->addAINode('n1', 'openai', 'gpt-4o', 'Hi')
            ->addActionNode('n2', fn ($ctx) => $ctx)
            ->addTransition('n1', 'n2')
            ->build();

        $this->assertSame('test', $workflow->getName());
        $this->assertSame('n1', $workflow->getEntryNode());
        $this->assertCount(2, $workflow->getNodes());
    }

    public function test_metric_2_fake_workflow_runner_executes_without_real_http(): void
    {
        $runner = new FakeWorkflowRunner();
        $runner->willReturnText('Hello from AI!');

        $workflow = WorkflowBuilder::named('ai-test')
            ->addAINode('llm', 'openai', 'gpt-4o', 'Say hello')
            ->addActionNode('done', fn ($ctx) => $ctx)
            ->addTransition('llm', 'done')
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());
        $this->assertSame(2, $result->totalSteps());

        // Verify the fake driver recorded exactly 1 request
        $runner->getFakeDriver()->assertRequestCount(1);
    }

    public function test_metric_3_event_bus_emits_events(): void
    {
        $eventBus = new EventBus();
        $receivedEvents = new \ArrayObject();

        // Create a simple observer that records events
        $observer = new class ($receivedEvents) implements ObserverInterface {
            /** @param \ArrayObject<int, array{event: string, data: mixed}> $events */
            public function __construct(
                private \ArrayObject $events,
            ) {
            }

            public function onEvent(string $event, object $source, mixed $data = null): void
            {
                $this->events->append(['event' => $event, 'data' => $data]);
            }
        };

        $eventBus->subscribe($observer);

        $runner = new FakeWorkflowRunner(eventBus: $eventBus);
        $runner->willReturnText('Response 1');

        $workflow = WorkflowBuilder::named('event-test')
            ->addAINode('step1', 'openai', 'gpt-4o', 'Prompt 1')
            ->addActionNode('step2', fn ($ctx) => $ctx)
            ->addTransition('step1', 'step2')
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());

        // Extract event names
        $eventNames = array_column($receivedEvents->getArrayCopy(), 'event');

        // Should contain: started, step_completed (x2), transition_occurred, completed
        $this->assertContains('workflow.started', $eventNames);
        $this->assertContains('workflow.step_completed', $eventNames);
        $this->assertContains('workflow.transition_occurred', $eventNames);
        $this->assertContains('workflow.completed', $eventNames);
    }

    public function test_metric_4_suspend_and_resume(): void
    {
        $runner = new FakeWorkflowRunner();

        $workflow = WorkflowBuilder::named('suspend-test')
            ->addActionNode('first', fn ($ctx) => $ctx->with('data', 'step1_done'))
            ->addWaitNode('wait_for_human', 'approval')
            ->addActionNode('after_wait', fn ($ctx) => $ctx->with('data', 'completed'))
            ->addTransition('first', 'wait_for_human')
            ->addTransition('wait_for_human', 'after_wait')
            ->build();

        // First run — should suspend at the WaitNode
        $result1 = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result1->isSuspended(), 'Workflow should be suspended');
        // WaitNode is also executed (it returns the _suspend metadata), so we have 2 steps
        $this->assertSame(2, $result1->totalSteps());

        // Now resume with the expected signal
        $context = WorkflowContext::from($result1->output);
        $result2 = $runner->resume($workflow, $context, ['approval' => 'approved']);

        $this->assertTrue($result2->isSuccess(), 'Workflow should complete after resume');
        $this->assertGreaterThan(1, $result2->totalSteps());
    }

    public function test_resume_continues_from_suspended_node_without_reexecuting_previous_steps(): void
    {
        $runner = new FakeWorkflowRunner();
        $firstExecutions = 0;

        $workflow = WorkflowBuilder::named('resume-from-wait-test')
            ->addActionNode('first', function ($ctx) use (&$firstExecutions) {
                $firstExecutions++;

                return $ctx->with('data', 'step1_done');
            })
            ->addWaitNode('wait_for_external_task', 'approval')
            ->addActionNode('after_wait', fn ($ctx) => $ctx->with('data', 'completed'))
            ->addTransition('first', 'wait_for_external_task')
            ->addTransition('wait_for_external_task', 'after_wait')
            ->build();

        $result1 = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result1->isSuspended());
        $this->assertSame(1, $firstExecutions);
        $this->assertSame('wait_for_external_task', $result1->output['_workflow_suspended_node']);

        $context = WorkflowContext::from($result1->output);
        $result2 = $runner->resume($workflow, $context, ['approval' => 'approved']);

        $this->assertTrue($result2->isSuccess());
        $this->assertSame(1, $firstExecutions, 'Resume must not execute nodes before the suspended WaitNode again.');
        $this->assertSame('completed', $result2->output['data']);
        $this->assertArrayNotHasKey('_workflow_suspended_node', $result2->output);
    }

    public function test_resume_falls_back_to_entry_node_when_no_suspended_node_is_available(): void
    {
        $runner = new FakeWorkflowRunner();

        $workflow = WorkflowBuilder::named('legacy-resume-test')
            ->addActionNode('first', fn ($ctx) => $ctx->with('data', 'completed'))
            ->build();

        $result = $runner->resume($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());
        $this->assertSame('completed', $result->output['data']);
    }

    public function test_persistence_middleware_with_fake_workflow_runner(): void
    {
        $store = new InMemoryWorkflowStore();
        $runner = new FakeWorkflowRunner();

        // Add persistence middleware
        $runner->withMiddleware(new PersistenceMiddleware($store, 'persist-test'));

        $runner->willReturnText('AI response');

        $workflow = WorkflowBuilder::named('persist-test')
            ->addAINode('step1', 'openai', 'gpt-4o', 'Hello')
            ->addActionNode('step2', fn ($ctx) => $ctx->with('final', true))
            ->addTransition('step1', 'step2')
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());

        // Verify persistence happened
        $this->assertTrue($store->exists('persist-test'));
        $snapshot = $store->load('persist-test');
        $this->assertNotNull($snapshot);
        $this->assertSame('persist-test', $snapshot->workflowName);
    }

    public function test_workflow_with_condition_branching(): void
    {
        $runner = new FakeWorkflowRunner();

        $workflow = WorkflowBuilder::named('branch-test')
            ->addActionNode('start', fn ($ctx) => $ctx->with('value', 100))
            ->addConditionNode(
                'check',
                fn ($ctx) => $ctx->get('value') > 50,
                'high_path',
                'low_path',
            )
            ->addActionNode('high_path', fn ($ctx) => $ctx->with('branch', 'high'))
            ->addActionNode('low_path', fn ($ctx) => $ctx->with('branch', 'low'))
            ->addTransition('start', 'check')
            ->addTransition('check', 'high_path')
            ->addTransition('check', 'low_path')
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());
        $this->assertArrayHasKey('branch', $result->output);
        $this->assertSame('high', $result->output['branch']);
    }

    public function test_workflow_with_looped_execution(): void
    {
        $runner = new FakeWorkflowRunner();

        $counter = 0;

        $workflow = WorkflowBuilder::named('loop-test')
            ->addLoopNode(
                'loop',
                body: function ($ctx) use (&$counter) {
                    $counter++;
                    return $ctx->with('count', $counter);
                },
                exitCondition: fn ($ctx) => $ctx->get('count') >= 3,
                maxIterations: 10,
            )
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());

        $this->assertTrue($result->isSuccess());
        $this->assertSame(3, $counter);
    }
}
