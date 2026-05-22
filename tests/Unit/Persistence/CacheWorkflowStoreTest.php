<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\Persistence;

use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Token27\NexusAI\Workflows\Enum\WorkflowStatus;
use Token27\NexusAI\Workflows\Exception\PersistenceException;
use Token27\NexusAI\Workflows\Persistence\CacheWorkflowStore;
use Token27\NexusAI\Workflows\ValueObject\WorkflowSnapshot;
use Token27\NexusAI\Workflows\ValueObject\WorkflowState;

final class CacheWorkflowStoreTest extends TestCase
{
    private function makeSnapshot(string $name = 'test-wf'): WorkflowSnapshot
    {
        return new WorkflowSnapshot(
            workflowName: $name,
            state: new WorkflowState(
                status: WorkflowStatus::Running,
                currentNode: 'step1',
                stepCount: 3,
                startedAt: 1000.0,
            ),
            contextData: ['key' => 'value'],
            createdAt: 2000.0,
        );
    }

    public function test_save_and_load_roundtrip(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $stored = null;

        $cache->method('set')->willReturnCallback(function (string $key, mixed $value, ?int $ttl) use (&$stored): bool {
            $stored = ['key' => $key, 'value' => $value, 'ttl' => $ttl];
            return true;
        });

        $cache->method('get')->willReturnCallback(function () use (&$stored): ?string {
            return $stored['value'] ?? null;
        });

        $store = new CacheWorkflowStore($cache, ttl: 3600, prefix: 'wf:');
        $snapshot = $this->makeSnapshot();

        $store->save($snapshot);
        $loaded = $store->load('test-wf');

        $this->assertNotNull($loaded);
        $this->assertSame('test-wf', $loaded->workflowName);
        $this->assertSame(WorkflowStatus::Running, $loaded->state->status);
        $this->assertSame('step1', $loaded->state->currentNode);
        $this->assertSame(3, $loaded->state->stepCount);
        $this->assertSame(['key' => 'value'], $loaded->contextData);
    }

    public function test_load_returns_null_when_not_found(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturn(null);

        $store = new CacheWorkflowStore($cache);
        $this->assertNull($store->load('nonexistent'));
    }

    public function test_delete_calls_cache_delete(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects($this->once())->method('delete')->with('wf:my-workflow');

        $store = new CacheWorkflowStore($cache, prefix: 'wf:');
        $store->delete('my-workflow');
    }

    public function test_exists_calls_cache_has(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('has')->willReturnMap([
            ['wf:existing', true],
            ['wf:missing', false],
        ]);

        $store = new CacheWorkflowStore($cache, prefix: 'wf:');
        $this->assertTrue($store->exists('existing'));
        $this->assertFalse($store->exists('missing'));
    }

    public function test_all_returns_empty_array(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $store = new CacheWorkflowStore($cache);

        $this->assertSame([], $store->all());
    }

    public function test_custom_prefix_and_ttl(): void
    {
        $cache = $this->createMock(CacheInterface::class);

        $cache->expects($this->once())
            ->method('set')
            ->with(
                'custom:my-wf',
                $this->isType('string'),
                7200,
            )
            ->willReturn(true);

        $store = new CacheWorkflowStore($cache, ttl: 7200, prefix: 'custom:');
        $store->save($this->makeSnapshot('my-wf'));
    }

    public function test_save_throws_persistence_exception_on_failure(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('set')->willThrowException(new \RuntimeException('Connection lost'));

        $store = new CacheWorkflowStore($cache);

        $this->expectException(PersistenceException::class);
        $this->expectExceptionMessageMatches('/Connection lost/');

        $store->save($this->makeSnapshot());
    }
}
