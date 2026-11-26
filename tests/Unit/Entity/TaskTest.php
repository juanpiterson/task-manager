<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Task;
use App\Enum\TaskStatus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class TaskTest extends TestCase
{
    public function testTaskIsCreatedWithUuidAndImmutableDates(): void
    {
        $task = new Task(
            'Write tests',
            TaskStatus::Pending,
            'Alice',
            new \DateTimeImmutable('2026-12-31'),
            'Automated coverage',
        );

        self::assertTrue(Uuid::isValid($task->getId()->toRfc4122()));
        self::assertSame('Write tests', $task->getTitle());
        self::assertSame(TaskStatus::Pending, $task->getStatus());
        self::assertSame('2026-12-31', $task->getDueDate()->format('Y-m-d'));
        self::assertInstanceOf(\DateTimeImmutable::class, $task->getCreatedAt());
        self::assertInstanceOf(\DateTimeImmutable::class, $task->getUpdatedAt());
    }

    public function testSettersUpdateValuesAndUpdatedAt(): void
    {
        $task = new Task(
            'Old title',
            TaskStatus::Pending,
            'Alice',
            new \DateTimeImmutable('2026-12-31'),
        );
        $originalUpdatedAt = $task->getUpdatedAt();
        usleep(1000);

        $task->setTitle('New title');
        $task->setStatus(TaskStatus::Done);
        $task->setDescription('Updated');
        $task->setResponsible('Bob');
        $task->setDueDate(new \DateTimeImmutable('2027-01-15'));

        self::assertSame('New title', $task->getTitle());
        self::assertSame(TaskStatus::Done, $task->getStatus());
        self::assertSame('Updated', $task->getDescription());
        self::assertSame('Bob', $task->getResponsible());
        self::assertSame('2027-01-15', $task->getDueDate()->format('Y-m-d'));
        self::assertGreaterThanOrEqual($originalUpdatedAt, $task->getUpdatedAt());
    }
}
