<?php

declare(strict_types=1);

namespace Token27\NexusAI\Workflows\Tests\Unit\ValueObject;

use PHPUnit\Framework\TestCase;
use Token27\NexusAI\Workflows\ValueObject\TransitionRecord;

final class TransitionRecordTest extends TestCase
{
    public function test_occurred(): void
    {
        $record = TransitionRecord::occurred('A', 'B', ['guard1' => true]);

        $this->assertSame('A', $record->from);
        $this->assertSame('B', $record->to);
        $this->assertSame(['guard1' => true], $record->guardResults);
        $this->assertGreaterThan(0, $record->timestamp);
    }
}
