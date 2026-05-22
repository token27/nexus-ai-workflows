<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Enum;

/**
 * Defines the types of nodes that can exist in a workflow graph.
 *
 * Each node type has different execution semantics — ActionNode runs arbitrary
 * code, AINode calls an LLM, ConditionNode branches the flow, etc.
 */
enum NodeType: string
{
    /** Executes a user-defined callable. */
    case Action = 'action';

    /** Calls an LLM via nexus-ai for text or structured output. */
    case AI = 'ai';

    /** Executes a nexus-ai ToolInterface tool. */
    case Tool = 'tool';

    /** Evaluates a condition and sets the next node based on the result. */
    case Condition = 'condition';

    /** Iterates a sub-workflow or callable until an exit condition is met. */
    case Loop = 'loop';

    /** Executes multiple child nodes in parallel using Fibers. */
    case Parallel = 'parallel';

    /** Suspends the workflow and waits for an external signal. */
    case Wait = 'wait';

    /** Invokes another workflow as a sub-routine. */
    case SubWorkflow = 'sub_workflow';
}
