<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Token27\NexusAI\Driver\DriverRegistry;
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Runner\WorkflowRunner;

$workflow = WorkflowBuilder::named('basic-action-workflow')
    ->addActionNode('normalize', function ($ctx) {
        return $ctx->with('title', trim((string) $ctx->get('title')));
    })
    ->addActionNode('slugify', function ($ctx) {
        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', (string) $ctx->get('title')));

        return $ctx->with('slug', trim($slug, '-'));
    })
    ->addTransition('normalize', 'slugify')
    ->build();

$runner = new WorkflowRunner(new DriverRegistry());
$result = $runner->run($workflow, WorkflowContext::from([
    'title' => '  NexusAI Workflows for Content Pipelines  ',
]));

echo json_encode([
    'title' => $result->output['title'],
    'slug' => $result->output['slug'],
], JSON_PRETTY_PRINT) . PHP_EOL;
