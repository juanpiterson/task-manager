<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\Task\CreateTaskRequest;
use App\DTO\Task\UpdateTaskRequest;
use App\Entity\Task;
use App\Enum\TaskStatus;
use App\Exception\ResourceNotFoundException;
use App\Exception\ValidationException;
use App\Repository\TaskRepository;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Uid\Uuid;

final class TaskService
{
    public function __construct(
        private readonly TaskRepository $repository,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function create(CreateTaskRequest $request): Task
    {
        $this->throwValidationErrors($this->validator->validate($request));
        $this->validateDueDate($request->dueDate);

        $task = new Task(
            title: $request->title,
            status: TaskStatus::from($request->status),
            responsible: $request->responsible,
            dueDate: $this->parseDueDate($request->dueDate),
            description: $request->description,
        );

        $this->repository->save($task);

        return $task;
    }

    public function list(int $page, int $limit, ?string $status, ?string $responsible): array
    {
        $taskStatus = null;
        if ($status !== null) {
            if (!in_array($status, TaskStatus::values(), true)) {
                throw new ValidationException(['status' => ['Invalid task status.']]);
            }
            $taskStatus = TaskStatus::from($status);
        }

        $page = max(1, $page);
        $limit = min(100, max(1, $limit));
        $result = $this->repository->findPaginated($page, $limit, $taskStatus, $responsible);
        $totalPages = $result['totalItems'] === 0 ? 0 : (int) ceil($result['totalItems'] / $limit);

        return [
            'items' => $result['items'],
            'pagination' => [
                'currentPage' => $page,
                'itemsPerPage' => $limit,
                'totalItems' => $result['totalItems'],
                'totalPages' => $totalPages,
            ],
        ];
    }

    public function find(string $id): Task
    {
        if (!Uuid::isValid($id)) {
            throw new ValidationException(['id' => ['This value is not a valid UUID.']]);
        }

        $task = $this->repository->find(Uuid::fromString($id));
        if (!$task instanceof Task) {
            throw new ResourceNotFoundException('Task not found.');
        }

        return $task;
    }

    public function update(Task $task, UpdateTaskRequest $request): Task
    {
        $this->throwValidationErrors($this->validator->validate($request));
        $this->validateDueDate($request->dueDate);
        $this->applyValues($task, $request->title, $request->description, $request->status, $request->responsible, $request->dueDate);
        $this->repository->save($task);

        return $task;
    }

    public function patch(Task $task, array $data): Task
    {
        $allowed = ['title', 'description', 'status', 'responsible', 'dueDate'];
        $errors = [];

        foreach (array_keys($data) as $key) {
            if (!in_array($key, $allowed, true)) {
                $errors[$key] = ['This field is not allowed.'];
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        if (array_key_exists('title', $data)) {
            $this->validateScalarField('title', $data['title'], true, 255, $errors);
        }
        if (array_key_exists('description', $data)) {
            if (!is_string($data['description']) && $data['description'] !== null) {
                $errors['description'] = ['This value should be of type string.'];
            }
        }
        if (array_key_exists('status', $data)) {
            if (!is_string($data['status']) || !in_array($data['status'], TaskStatus::values(), true)) {
                $errors['status'] = ['Invalid task status.'];
            }
        }
        if (array_key_exists('responsible', $data)) {
            $this->validateScalarField('responsible', $data['responsible'], true, 255, $errors);
        }
        if (array_key_exists('dueDate', $data)) {
            if (!is_string($data['dueDate']) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['dueDate']) !== 1) {
                $errors['dueDate'] = ['This value should match YYYY-MM-DD format.'];
            } else {
                try {
                    $this->validateDueDate($data['dueDate']);
                } catch (ValidationException $exception) {
                    $errors['dueDate'] = $exception->getErrors()['dueDate'];
                }
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $this->applyValues(
            $task,
            array_key_exists('title', $data) ? $data['title'] : $task->getTitle(),
            array_key_exists('description', $data) ? $data['description'] : $task->getDescription(),
            array_key_exists('status', $data) ? $data['status'] : $task->getStatus()->value,
            array_key_exists('responsible', $data) ? $data['responsible'] : $task->getResponsible(),
            array_key_exists('dueDate', $data) ? $data['dueDate'] : $task->getDueDate()->format('Y-m-d'),
        );
        $this->repository->save($task);

        return $task;
    }

    public function delete(Task $task): void
    {
        $this->repository->remove($task);
    }

    private function applyValues(Task $task, string $title, ?string $description, string $status, string $responsible, string $dueDate): void
    {
        $task->setTitle($title);
        $task->setDescription($description);
        $task->setStatus(TaskStatus::from($status));
        $task->setResponsible($responsible);
        $task->setDueDate($this->parseDueDate($dueDate));
    }

    private function validateDueDate(?string $dueDate): void
    {
        if (!is_string($dueDate) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) !== 1) {
            throw new ValidationException(['dueDate' => ['This value should match YYYY-MM-DD format.']]);
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new ValidationException(['dueDate' => ['This value is not a valid date.']]);
        }
    }

    private function parseDueDate(string $dueDate): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
    }

    private function validateScalarField(string $field, mixed $value, bool $required, int $maxLength, array &$errors): void
    {
        if (!is_string($value) || ($required && trim($value) === '')) {
            $errors[$field] = ['This value should not be blank.'];
        } elseif (mb_strlen($value) > $maxLength) {
            $errors[$field] = [sprintf('This value is too long. It should have %d characters or less.', $maxLength)];
        }
    }

    private function throwValidationErrors(ConstraintViolationListInterface $violations): void
    {
        if (count($violations) === 0) {
            return;
        }

        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        throw new ValidationException($errors);
    }
}
