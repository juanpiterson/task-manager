<?php

declare(strict_types=1);

namespace App\Tests\Unit\Enum;

use App\Enum\TaskStatus;
use PHPUnit\Framework\TestCase;

final class TaskStatusTest extends TestCase
{
    public function testSupportedValues(): void
    {
        self::assertSame(['pending', 'in_progress', 'done'], TaskStatus::values());
        self::assertSame(TaskStatus::Pending, TaskStatus::from('pending'));
        self::assertSame(TaskStatus::InProgress, TaskStatus::from('in_progress'));
        self::assertSame(TaskStatus::Done, TaskStatus::from('done'));
    }

    public function testInvalidValueIsRejected(): void
    {
        $this->expectException(\ValueError::class);
        TaskStatus::from('invalid');
    }
}
