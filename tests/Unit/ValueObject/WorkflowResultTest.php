<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\ValueObject;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\ValueObject\StepResult;
use Token27\NexusAI\Workflows\ValueObject\WorkflowResult;
use Token27\NexusAI\Workflows\ValueObject\WorkflowState;

final class WorkflowResultTest extends TestCase
{
    public function test_is_success(): void
    {
        $state = WorkflowState::initial('start');
        $completedState = $state->completed();
        $result = new WorkflowResult(state: $completedState);

        $this->assertTrue($result->isSuccess());
        $this->assertFalse($result->isFailed());
        $this->assertFalse($result->isSuspended());
    }

    public function test_is_failed(): void
    {
        $state = WorkflowState::initial('start');
        $failedState = $state->failed();
        $result = new WorkflowResult(state: $failedState);

        $this->assertTrue($result->isFailed());
        $this->assertFalse($result->isSuccess());
    }

    public function test_total_steps(): void
    {
        $context = WorkflowContext::empty();
        $steps = [
            StepResult::success($context),
            StepResult::success($context),
            StepResult::success($context),
        ];

        $result = new WorkflowResult(
            state: WorkflowState::initial('start')->completed(),
            steps: $steps,
        );

        $this->assertSame(3, $result->totalSteps());
    }

    public function test_get_error(): void
    {
        $context = WorkflowContext::empty();
        $steps = [
            StepResult::success($context),
            StepResult::failure($context, 'First error'),
            StepResult::failure($context, 'Second error'),
        ];

        $result = new WorkflowResult(
            state: WorkflowState::initial('start')->failed(),
            steps: $steps,
        );

        $this->assertSame('First error', $result->getError());
    }
}
