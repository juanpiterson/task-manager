<?php

declare(strict_types=1);

namespace App\DTO\Task;

use App\Entity\Task;

final class TaskResponse
{
    public static function fromEntity(Task $task): array
    {
        return [
            'id' => $task->getId()->toRfc4122(),
            'title' => $task->getTitle(),
            'description' => $task->getDescription(),
            'status' => $task->getStatus()->value,
            'responsible' => $task->getResponsible(),
            'dueDate' => $task->getDueDate()->format('Y-m-d'),
            'createdAt' => $task->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $task->getUpdatedAt()->format(DATE_ATOM),
        ];
    }
}
