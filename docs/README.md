# NexusAI Workflows Documentation

Welcome to the NexusAI Workflows documentation. Find what you need:

## Getting Started

| | |
|---|---|
| [Getting Started](getting-started.md) | Installation, requirements, first workflow |

## Core Concepts

| | |
|---|---|
| [WorkflowBuilder](workflow-builder.md) | Fluent API for constructing workflow graphs |
| [Node Types](node-types.md) | ActionNode, AINode, ToolNode, ConditionNode, LoopNode, ParallelNode, WaitNode, SubWorkflowNode |
| [Transitions & Guards](transitions-and-guards.md) | Connecting nodes, ExpressionGuard, AIGuard, priority routing |
| [WorkflowRunner](workflow-runner.md) | Executing workflows, middleware pipeline, dependency injection |
| [Context & State](context-and-state.md) | WorkflowContext, immutability, WorkflowState, WorkflowResult |

## Advanced

| | |
|---|---|
| [Persistence](persistence.md) | Suspend/resume, FileWorkflowStore, CacheWorkflowStore |
| [Observability](observability.md) | EventBus, 9 event DTOs, custom observers |
| [Testing](testing.md) | FakeWorkflowRunner, assertions, PHPUnit examples |

---

> Back to [README](../README.md)
