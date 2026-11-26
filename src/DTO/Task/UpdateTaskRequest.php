<?php

declare(strict_types=1);

namespace App\DTO\Task;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateTaskRequest
{
    #[Assert\NotBlank(message: 'This value should not be blank.')]
    #[Assert\Length(max: 255)]
    public ?string $title = null;

    #[Assert\Type(type: 'string')]
    public ?string $description = null;

    #[Assert\NotBlank(message: 'This value should not be blank.')]
    #[Assert\Choice(choices: ['pending', 'in_progress', 'done'], message: 'Invalid task status.')]
    public ?string $status = null;

    #[Assert\NotBlank(message: 'This value should not be blank.')]
    #[Assert\Length(max: 255)]
    public ?string $responsible = null;

    #[Assert\NotBlank(message: 'This value should not be blank.')]
    #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/', message: 'This value should match YYYY-MM-DD format.')]
    public ?string $dueDate = null;

    public static function fromArray(array $data): self
    {
        $request = new self();
        $request->title = array_key_exists('title', $data) ? $data['title'] : null;
        $request->description = array_key_exists('description', $data) ? $data['description'] : null;
        $request->status = array_key_exists('status', $data) ? $data['status'] : null;
        $request->responsible = array_key_exists('responsible', $data) ? $data['responsible'] : null;
        $request->dueDate = array_key_exists('dueDate', $data) ? $data['dueDate'] : null;

        return $request;
    }
}
