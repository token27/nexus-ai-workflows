# Changelog

## 1.0.0 (2026-06-XX)

- Initial release
- Graph-based workflow engine with 9 node types (Action, AI, Tool, Condition, Loop, Parallel, Wait, SubWorkflow)
- Fluent WorkflowBuilder API
- WorkflowRunner with onion middleware pipeline (Timeout, Logging, Retry, Persistence)
- FakeWorkflowRunner for testing without HTTP calls
- Persistence: InMemoryWorkflowStore, FileWorkflowStore
- 8 observability events integrated with nexus-ai EventBus
- 6 typed exceptions with contextual metadata
- Zero framework dependencies (PSR-only + nexus-ai)
- PHP 8.2+ readonly classes and enums
- PHPStan level 6
