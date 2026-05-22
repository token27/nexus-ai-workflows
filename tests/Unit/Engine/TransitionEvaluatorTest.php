<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Engine;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\Guard;
use Token27\NexusAI\Workflows\Engine\Transition;
use Token27\NexusAI\Workflows\Engine\TransitionEvaluator;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Exception\TransitionNotFoundException;

final class TransitionEvaluatorTest extends TestCase
{
    public function test_evaluate_by_priority(): void
    {
        $evaluator = new TransitionEvaluator();
        $ctx = WorkflowContext::empty();

        $t1 = new Transition('A', 'B', [], 10);
        $t2 = new Transition('A', 'C', [], 0);

        $result = $evaluator->evaluate([$t1, $t2], $ctx);
        $this->assertSame('C', $result->getTo());
    }

    public function test_evaluate_with_guards(): void
    {
        $evaluator = new TransitionEvaluator();
        $ctx = WorkflowContext::from(['flag' => true]);

        $guarded = new Transition('A', 'B', [
            Guard::contextHas('needs_flag', 'flag'),
        ]);
        $unguarded = new Transition('A', 'C');

        $result = $evaluator->evaluate([$guarded, $unguarded], $ctx);
        $this->assertSame('B', $result->getTo());
    }

    public function test_evaluate_with_next_node_from_context(): void
    {
        $evaluator = new TransitionEvaluator();
        $ctx = WorkflowContext::from(['_next_node' => 'C']);

        $t1 = new Transition('A', 'B');
        $t2 = new Transition('A', 'C');

        $result = $evaluator->evaluate([$t1, $t2], $ctx);
        $this->assertSame('C', $result->getTo());
    }

    public function test_no_transitions_throws(): void
    {
        $evaluator = new TransitionEvaluator();
        $ctx = WorkflowContext::empty();

        $this->expectException(TransitionNotFoundException::class);
        $evaluator->evaluate([], $ctx);
    }

    public function test_all_guards_fail_throws(): void
    {
        $evaluator = new TransitionEvaluator();
        $ctx = WorkflowContext::empty();

        $guarded = new Transition('A', 'B', [
            Guard::contextHas('needs_missing', 'missing_key'),
        ]);

        $this->expectException(TransitionNotFoundException::class);
        $evaluator->evaluate([$guarded], $ctx);
    }
}
