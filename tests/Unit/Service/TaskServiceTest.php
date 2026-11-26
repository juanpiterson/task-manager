<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\DTO\Task\CreateTaskRequest;
use App\DTO\Task\UpdateTaskRequest;
use App\Entity\Task;
use App\Enum\TaskStatus;
use App\Exception\ValidationException;
use App\Repository\TaskRepository;
use App\Service\TaskService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class TaskServiceTest extends TestCase
{
    private function createService(TaskRepository $repository): TaskService
    {
        return new TaskService($repository, Validation::createValidator());
    }

    public function testCreateTask(): void
    {
        $repository = $this->createMock(TaskRepository::class);
        $repository->expects(self::once())->method('save');
        $service = $this->createService($repository);

        $request = CreateTaskRequest::fromArray([
            'title' => 'Unit task',
            'description' => 'Created by service',
            'status' => 'pending',
            'responsible' => 'Alice',
            'dueDate' => '2026-12-31',
        ]);

        $task = $service->create($request);

        self::assertSame('Unit task', $task->getTitle());
        self::assertSame('Alice', $task->getResponsible());
        self::assertSame('pending', $task->getStatus()->value);
    }

    public function testCreateRejectsInvalidPayload(): void
    {
        $repository = $this->createMock(TaskRepository::class);
        $repository->expects(self::never())->method('save');
        $service = $this->createService($repository);

        $this->expectException(ValidationException::class);
        $service->create(CreateTaskRequest::fromArray([
            'title' => '',
            'status' => 'invalid',
            'responsible' => '',
            'dueDate' => 'invalid',
        ]));
    }

    public function testUpdateTask(): void
    {
        $repository = $this->createMock(TaskRepository::class);
        $repository->expects(self::once())->method('save');
        $service = $this->createService($repository);

        $task = new Task('Old', TaskStatus::Pending, 'Alice', new \DateTimeImmutable('2026-12-31'));

        $updated = $service->update($task, UpdateTaskRequest::fromArray([
            'title' => 'Updated',
            'description' => 'Changed',
            'status' => 'done',
            'responsible' => 'Bob',
            'dueDate' => '2027-01-15',
        ]));

        self::assertSame('Updated', $updated->getTitle());
        self::assertSame('Bob', $updated->getResponsible());
        self::assertSame('done', $updated->getStatus()->value);
    }

    public function testPatchPreservesUnspecifiedFields(): void
    {
        $repository = $this->createMock(TaskRepository::class);
        $repository->expects(self::once())->method('save');
        $service = $this->createService($repository);

        $task = new Task('Original', TaskStatus::Pending, 'Alice', new \DateTimeImmutable('2026-12-31'));

        $updated = $service->patch($task, ['status' => 'in_progress']);

        self::assertSame('Original', $updated->getTitle());
        self::assertSame('Alice', $updated->getResponsible());
        self::assertSame('in_progress', $updated->getStatus()->value);
    }

    public function testListClampsPaginationAndReturnsMetadata(): void
    {
        $repository = $this->createMock(TaskRepository::class);
        $repository->expects(self::once())
            ->method('findPaginated')
            ->with(1, 100, null, null)
            ->willReturn(['items' => [], 'totalItems' => 0]);
        $service = $this->createService($repository);

        $result = $service->list(0, 500, null, null);

        self::assertSame(1, $result['pagination']['currentPage']);
        self::assertSame(100, $result['pagination']['itemsPerPage']);
        self::assertSame(0, $result['pagination']['totalItems']);
        self::assertSame(0, $result['pagination']['totalPages']);
    }
}
