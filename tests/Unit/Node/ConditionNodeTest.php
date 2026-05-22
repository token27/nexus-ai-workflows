<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Node;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Node\ConditionNode;

final class ConditionNodeTest extends TestCase
{
    public function test_true_branch(): void
    {
        $node = new ConditionNode(
            fn ($ctx) => $ctx->get('value') > 50,
            'high_path',
            'low_path',
        );

        $result = $node->execute(WorkflowContext::from(['value' => 100]));

        $this->assertTrue($result->success);
        $this->assertSame('high_path', $result->context->get('_next_node'));
        $this->assertSame('true', $result->metadata['branch']);
    }

    public function test_false_branch(): void
    {
        $node = new ConditionNode(
            fn ($ctx) => $ctx->get('value') > 50,
            'high_path',
            'low_path',
        );

        $result = $node->execute(WorkflowContext::from(['value' => 10]));

        $this->assertTrue($result->success);
        $this->assertSame('low_path', $result->context->get('_next_node'));
        $this->assertSame('false', $result->metadata['branch']);
    }

    public function test_exception_returns_failure(): void
    {
        $node = new ConditionNode(
            fn ($ctx) => throw new \LogicException('Bad condition'),
            'a',
            'b',
        );

        $result = $node->execute(WorkflowContext::empty());
        $this->assertFalse($result->success);
        $this->assertSame('Bad condition', $result->error);
    }

    public function test_get_type_returns_condition(): void
    {
        $node = new ConditionNode(fn ($ctx) => true, 'a', 'b');
        $this->assertSame(NodeType::Condition, $node->getType());
    }
}
