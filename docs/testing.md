# Testing

## FakeWorkflowRunner

Test workflows without HTTP calls. Wraps NexusAI's `FakeDriver` and provides assertion helpers.

```php
use Token27\NexusAI\Workflows\Runner\FakeWorkflowRunner;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;

$fake = new FakeWorkflowRunner();
$fake->willReturnText('Generated content', 'Reviewed content');

$result = $fake->run($workflow, WorkflowContext::from(['_input' => 'test']));
```

## Configuring Responses

### Text Responses

```php
$fake->willReturnText('Response 1', 'Response 2', 'Response 3');
// Each AINode call consumes the next response in order
```

### Structured Responses

```php
$fake->willReturnForModel('gpt-4o', new MyDTO(name: 'John', age: 30));
// AINode with outputClass will receive this DTO
```

## Assertions

Access the underlying `FakeDriver` for assertions:

```php
$driver = $fake->getFakeDriver();

$driver->assertRequestCount(2);           // Exactly 2 LLM calls
$driver->assertPromptContains('test');     // A prompt contained 'test'
$driver->assertUsedModel('gpt-4o');        // Used this model
```

## Full PHPUnit Example

```php
final class ContentPipelineTest extends TestCase
{
    public function test_pipeline_generates_and_reviews(): void
    {
        $workflow = WorkflowBuilder::named('pipeline')
            ->addAINode('generate', 'openai', 'gpt-4o', 'Write about: {{topic}}', outputKey: 'content')
            ->addAINode('review', 'openai', 'gpt-4o', 'Review: {{content}}', outputKey: 'review')
            ->addTransition('generate', 'review')
            ->build();

        $fake = new FakeWorkflowRunner();
        $fake->willReturnText('Great article about PHP', 'Approved: well-written');

        $result = $fake->run($workflow, WorkflowContext::from(['topic' => 'PHP']));

        $this->assertSame('Approved: well-written', $result->output['review']);
        $fake->getFakeDriver()->assertRequestCount(2);
    }
}
```

## Testing Guards

```php
public function test_guarded_transition(): void
{
    $workflow = WorkflowBuilder::named('guarded')
        ->addActionNode('check', fn ($ctx) => $ctx->with('score', 90))
        ->addActionNode('pass', fn ($ctx) => $ctx->with('result', 'passed'))
        ->addActionNode('fail', fn ($ctx) => $ctx->with('result', 'failed'))
        ->addGuardedTransition('check', 'pass', new ExpressionGuard(fn ($ctx) => $ctx->get('score') >= 80))
        ->addGuardedTransition('check', 'fail', new ExpressionGuard(fn ($ctx) => $ctx->get('score') < 80))
        ->build();

    $fake = new FakeWorkflowRunner();
    $result = $fake->run($workflow, WorkflowContext::empty());

    $this->assertSame('passed', $result->output['result']);
}
```

---

> Back to [README](../README.md)
