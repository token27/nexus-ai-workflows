<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Runner;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Contract\ObserverInterface;
use Token27\NexusAI\Observability\EventBus;
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Observability\Event\StepCompleted;
use Token27\NexusAI\Workflows\Observability\Event\StepStarted;
use Token27\NexusAI\Workflows\Observability\Event\WorkflowCompleted;
use Token27\NexusAI\Workflows\Observability\Event\WorkflowStarted;
use Token27\NexusAI\Workflows\Runner\FakeWorkflowRunner;

final class WorkflowRunnerEventDtoTest extends TestCase
{
    public function test_emits_typed_event_dtos_not_stdclass(): void
    {
        $eventBus = new EventBus();
        $events = [];

        $observer = new class ($events) implements ObserverInterface {
            private array $events;

            public function __construct(array &$events)
            {
                $this->events = &$events;
            }

            public function onEvent(string $event, object $source, mixed $data = null): void
            {
                $this->events[] = ['name' => $event, 'data' => $data];
            }
        };

        $eventBus->subscribe($observer);

        $runner = new FakeWorkflowRunner(eventBus: $eventBus);
        $runner->willReturnText('Hello');

        $workflow = WorkflowBuilder::named('dto-test')
            ->addAINode('step1', 'openai', 'gpt-4o', 'Hello')
            ->addActionNode('step2', fn ($ctx) => $ctx)
            ->addTransition('step1', 'step2')
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());
        $this->assertTrue($result->isSuccess());

        // Extract event data objects
        $dataObjects = array_column($events, 'data');
        $types = array_map(fn ($d) => $d !== null ? get_class($d) : null, $dataObjects);

        // CRITICAL: Verify NO stdClass objects — all should be typed DTOs
        foreach ($dataObjects as $data) {
            if ($data !== null) {
                $this->assertNotInstanceOf(\stdClass::class, $data, 'Event data must be typed DTO, not stdClass');
            }
        }

        // Verify specific event types were emitted
        $this->assertTrue(
            in_array(WorkflowStarted::class, $types),
            'WorkflowStarted DTO must be emitted',
        );
        $this->assertTrue(
            in_array(StepStarted::class, $types),
            'StepStarted DTO must be emitted',
        );
        $this->assertTrue(
            in_array(StepCompleted::class, $types),
            'StepCompleted DTO must be emitted',
        );
        $this->assertTrue(
            in_array(WorkflowCompleted::class, $types),
            'WorkflowCompleted DTO must be emitted',
        );
    }

    public function test_emits_step_failed_and_workflow_failed_on_error(): void
    {
        $eventBus = new EventBus();
        $events = [];

        $observer = new class ($events) implements ObserverInterface {
            private array $events;

            public function __construct(array &$events)
            {
                $this->events = &$events;
            }

            public function onEvent(string $event, object $source, mixed $data = null): void
            {
                $this->events[] = ['name' => $event, 'data' => $data];
            }
        };

        $eventBus->subscribe($observer);

        $runner = new FakeWorkflowRunner(eventBus: $eventBus);

        $workflow = WorkflowBuilder::named('fail-test')
            ->addActionNode('crash', fn ($ctx) => throw new \RuntimeException('boom'))
            ->build();

        $result = $runner->run($workflow, WorkflowContext::empty());
        $this->assertTrue($result->isFailed());

        $eventNames = array_column($events, 'name');
        $this->assertContains('workflow.step_failed', $eventNames);
        $this->assertContains('workflow.failed', $eventNames);

        // Verify the StepFailed DTO carries the error message
        foreach ($events as $e) {
            if ($e['name'] === 'workflow.step_failed') {
                $this->assertInstanceOf(\Token27\NexusAI\Workflows\Observability\Event\StepFailed::class, $e['data']);
                $this->assertSame('boom', $e['data']->error);
            }
        }
    }

    public function test_step_started_emitted_before_step_completed(): void
    {
        $eventBus = new EventBus();
        $eventNames = [];

        $observer = new class ($eventNames) implements ObserverInterface {
            private array $names;

            public function __construct(array &$names)
            {
                $this->names = &$names;
            }

            public function onEvent(string $event, object $source, mixed $data = null): void
            {
                $this->names[] = $event;
            }
        };

        $eventBus->subscribe($observer);

        $runner = new FakeWorkflowRunner(eventBus: $eventBus);
        $workflow = WorkflowBuilder::named('order-test')
            ->addActionNode('step', fn ($ctx) => $ctx)
            ->build();

        $runner->run($workflow, WorkflowContext::empty());

        // StepStarted must appear BEFORE StepCompleted
        $startIdx = array_search('workflow.step_started', $eventNames);
        $completeIdx = array_search('workflow.step_completed', $eventNames);

        $this->assertNotFalse($startIdx, 'StepStarted must be emitted');
        $this->assertNotFalse($completeIdx, 'StepCompleted must be emitted');
        $this->assertLessThan($completeIdx, $startIdx, 'StepStarted must come before StepCompleted');
    }
}
