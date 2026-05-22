<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Runner\FakeWorkflowRunner;

function buildArticleWorkflow(): \Token27\NexusAI\Workflows\Contract\WorkflowInterface
{
    return WorkflowBuilder::named('article-generation')
        ->addAINode(
            name: 'generate_structure',
            provider: 'openai',
            model: 'gpt-4o-mini',
            prompt: 'Create an article structure for {{topic}}',
            outputKey: 'structure',
        )
        ->addWaitNode('wait_for_section_task', signalKey: 'sections_ready')
        ->addAINode(
            name: 'fill_sections',
            provider: 'openai',
            model: 'gpt-4o',
            prompt: 'Fill these sections: {{section_titles_text}}',
            outputKey: 'body',
        )
        ->addWaitNode('wait_for_image_task', signalKey: 'images_ready')
        ->addActionNode('assemble', function ($ctx) {
            return $ctx->with('article', [
                'structure' => $ctx->get('structure'),
                'sections' => $ctx->get('section_titles'),
                'body' => $ctx->get('body'),
                'images' => $ctx->get('images'),
            ]);
        })
        ->addTransition('generate_structure', 'wait_for_section_task')
        ->addTransition('wait_for_section_task', 'fill_sections')
        ->addTransition('fill_sections', 'wait_for_image_task')
        ->addTransition('wait_for_image_task', 'assemble')
        ->build();
}

function saveState(string $path, array $state): void
{
    file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT));
}

function loadState(string $path): array
{
    return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

$stateFile = sys_get_temp_dir() . '/nexus-ai-workflows-article-state.json';
$workflow = buildArticleWorkflow();
$runner = new FakeWorkflowRunner();
$runner->willReturnText(
    'Intro, benefits, architecture, implementation plan',
    'Generated article body with all sections filled.',
);

// Task 1: generate structure, then suspend.
$task1 = $runner->run($workflow, WorkflowContext::from([
    'topic' => 'using AI workflows in CakePHP tasks',
]));

saveState($stateFile, $task1->output);
echo "Task 1 status: {$task1->state->status->value}" . PHP_EOL;
echo "Suspended at: {$task1->output['_workflow_suspended_node']}" . PHP_EOL;

// Task 2: read stored state, add section titles, resume, then suspend again.
$task2Context = WorkflowContext::from(loadState($stateFile));
$task2 = $runner->resume($workflow, $task2Context, [
    'sections_ready' => true,
    'section_titles' => ['Intro', 'Benefits', 'Architecture', 'Implementation plan'],
    'section_titles_text' => 'Intro, Benefits, Architecture, Implementation plan',
]);

saveState($stateFile, $task2->output);
echo "Task 2 status: {$task2->state->status->value}" . PHP_EOL;
echo "Suspended at: {$task2->output['_workflow_suspended_node']}" . PHP_EOL;

// Task 3: read stored state, add image metadata, resume, and complete.
$task3Context = WorkflowContext::from(loadState($stateFile));
$task3 = $runner->resume($workflow, $task3Context, [
    'images_ready' => true,
    'images' => ['hero' => 'hero-image.webp'],
]);

echo "Task 3 status: {$task3->state->status->value}" . PHP_EOL;
echo json_encode($task3->output['article'], JSON_PRETTY_PRINT) . PHP_EOL;

@unlink($stateFile);
