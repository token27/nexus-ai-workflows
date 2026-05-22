<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\ValueObject;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\ValueObject\StepResult;

final class StepResultTest extends TestCase
{
    public function test_success_factory(): void
    {
        $context = WorkflowContext::empty();
        $result = StepResult::success($context, 42.0, ['key' => 'value']);

        $this->assertTrue($result->success);
        $this->assertNull($result->error);
        $this->assertSame(42.0, $result->elapsedMs);
        $this->assertSame(['key' => 'value'], $result->metadata);
    }

    public function test_failure_factory(): void
    {
        $context = WorkflowContext::empty();
        $result = StepResult::failure($context, 'Something broke', 10.0);

        $this->assertFalse($result->success);
        $this->assertSame('Something broke', $result->error);
        $this->assertSame(10.0, $result->elapsedMs);
    }
}
