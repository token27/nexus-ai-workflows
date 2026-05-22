<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Node;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Tool\PropertyType;
use Token27\NexusAI\Tool\Tool;
use Token27\NexusAI\Tool\ToolProperty;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Enum\NodeType;
use Token27\NexusAI\Workflows\Node\ToolNode;

final class ToolNodeTest extends TestCase
{
    private function makeTool(string $name = 'test_tool', ?callable $handler = null): Tool
    {
        $tool = Tool::make($name, 'A test tool')
            ->addProperty(new ToolProperty(
                name: 'input',
                type: PropertyType::String,
                description: 'Input data',
            ));

        if ($handler !== null) {
            $tool->setCallable($handler);
        } else {
            $tool->setCallable(fn (array $args) => 'Result: ' . ($args['input'] ?? ''));
        }

        return $tool;
    }

    public function test_executes_tool_and_stores_result(): void
    {
        $tool = $this->makeTool();
        $node = new ToolNode($tool, inputKey: 'args', outputKey: 'result');

        $ctx = WorkflowContext::from(['args' => ['input' => 'hello']]);
        $result = $node->execute($ctx);

        $this->assertTrue($result->success);
        $this->assertSame('Result: hello', $result->context->get('result'));
    }

    public function test_failure_when_input_not_array(): void
    {
        $tool = $this->makeTool();
        $node = new ToolNode($tool, inputKey: 'args');

        $ctx = WorkflowContext::from(['args' => 'not_an_array']);
        $result = $node->execute($ctx);

        $this->assertFalse($result->success);
        $this->assertStringContainsString('array', $result->error);
    }

    public function test_failure_when_tool_throws(): void
    {
        $tool = $this->makeTool(handler: fn () => throw new \RuntimeException('Tool broke'));
        $node = new ToolNode($tool);

        $result = $node->execute(WorkflowContext::from(['tool_input' => []]));

        $this->assertFalse($result->success);
        $this->assertSame('Tool broke', $result->error);
    }

    public function test_metadata_includes_tool_name(): void
    {
        $tool = $this->makeTool('my_tool');
        $node = new ToolNode($tool);

        $result = $node->execute(WorkflowContext::from(['tool_input' => ['input' => 'x']]));
        $this->assertSame('my_tool', $result->metadata['toolName']);
    }

    public function test_get_type_returns_tool(): void
    {
        $tool = $this->makeTool();
        $node = new ToolNode($tool);
        $this->assertSame(NodeType::Tool, $node->getType());
    }
}
