# Examples

Run examples from the package root after installing dependencies:

```bash
composer install
php examples/01-basic-action-workflow.php
```

Available examples:

- `01-basic-action-workflow.php`: pure PHP workflow using ActionNode.
- `02-fake-ai-workflow.php`: AI workflow tested with FakeWorkflowRunner, no API keys needed.
- `03-suspend-resume-tasks.php`: CakePHP-style phased execution with WaitNode and resume.
- `04-branch-loop-workflow.php`: ConditionNode and LoopNode.

