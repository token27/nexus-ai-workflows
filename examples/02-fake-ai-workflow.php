<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Runner\FakeWorkflowRunner;

$workflow = WorkflowBuilder::named('fake-ai-workflow')
    ->addAINode(
        name: 'research',
        provider: 'openai',
        model: 'gpt-4o-mini',
        prompt: 'Research the topic: {{topic}}',
        outputKey: 'research_notes',
    )
    ->addActionNode('summarize', function ($ctx) {
        return $ctx->with('summary', 'Summary: ' . $ctx->get('research_notes'));
    })
    ->addTransition('research', 'summarize')
    ->build();

$runner = new FakeWorkflowRunner();
$runner->willReturnText('Use workflows to split long content generation into reliable phases.');

$result = $runner->run($workflow, WorkflowContext::from([
    'topic' => 'AI article generation',
]));

echo json_encode([
    'research_notes' => $result->output['research_notes'],
    'summary' => $result->output['summary'],
], JSON_PRETTY_PRINT) . PHP_EOL;
