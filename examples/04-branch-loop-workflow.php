<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Token27\NexusAI\Driver\DriverRegistry;
use Token27\NexusAI\Workflows\Engine\WorkflowBuilder;
use Token27\NexusAI\Workflows\Engine\WorkflowContext;
use Token27\NexusAI\Workflows\Runner\WorkflowRunner;

$workflow = WorkflowBuilder::named('branch-loop-workflow')
    ->addActionNode('start', fn ($ctx) => $ctx->with('quality_score', 82)->with('count', 0))
    ->addConditionNode(
        name: 'quality_gate',
        condition: fn ($ctx) => $ctx->get('quality_score') >= 80,
        trueBranch: 'approved_path',
        falseBranch: 'revision_path',
    )
    ->addLoopNode(
        name: 'approved_path',
        body: fn ($ctx) => $ctx->with('count', $ctx->get('count', 0) + 1),
        exitCondition: fn ($ctx) => $ctx->get('count') >= 3,
    )
    ->addActionNode('revision_path', fn ($ctx) => $ctx->with('needs_revision', true))
    ->addTransition('start', 'quality_gate')
    ->addTransition('quality_gate', 'approved_path')
    ->addTransition('quality_gate', 'revision_path')
    ->build();

$runner = new WorkflowRunner(new DriverRegistry());
$result = $runner->run($workflow, WorkflowContext::empty());

echo json_encode([
    'quality_score' => $result->output['quality_score'],
    'approved_iterations' => $result->output['count'],
    'needs_revision' => $result->output['needs_revision'] ?? false,
], JSON_PRETTY_PRINT) . PHP_EOL;
