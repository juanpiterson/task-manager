<?php

declare(strict_types=1);

namespace App\Mapper;

use App\Entity\Task;

final class TaskMapper
{
    public function toResponse(Task $task): array
    {
        return \App\DTO\Task\TaskResponse::fromEntity($task);
    }
}
