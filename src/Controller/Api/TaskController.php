<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\Task\CreateTaskRequest;
use App\DTO\Task\UpdateTaskRequest;
use App\Exception\BadRequestException;
use App\Mapper\TaskMapper;
use App\Service\TaskService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use OpenApi\Attributes as OA;

#[Route('/api/v1')]
#[OA\Tag(name: 'Tasks')]
final class TaskController extends AbstractController
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly TaskMapper $taskMapper,
    ) {
    }

    #[Route('', name: 'api_v1_index', methods: ['GET'])]
    #[OA\Get(
        summary: 'Task API base information',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Available API resources',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'name', type: 'string', example: 'Task Manager API'),
                        new OA\Property(property: 'version', type: 'string', example: '1.0'),
                        new OA\Property(property: 'tasks', type: 'string', example: '/api/v1/tasks'),
                        new OA\Property(property: 'documentation', type: 'string', example: '/api/doc'),
                    ]
                )
            ),
        ]
    )]
    public function index(): JsonResponse
    {
        return new JsonResponse([
            'name' => 'Task Manager API',
            'version' => '1.0',
            'tasks' => '/api/v1/tasks',
            'documentation' => '/api/doc',
        ]);
    }

    #[Route('/tasks', name: 'api_tasks_create', methods: ['POST'])]
    #[OA\Post(
        summary: 'Create a task',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'status', 'responsible', 'dueDate'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Implement Phase 5'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Build API documentation'),
                    new OA\Property(property: 'status', type: 'string', enum: ['pending', 'in_progress', 'done'], example: 'pending'),
                    new OA\Property(property: 'responsible', type: 'string', maxLength: 255, example: 'John Doe'),
                    new OA\Property(property: 'dueDate', type: 'string', format: 'date', example: '2026-12-15'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Task created', headers: [new OA\Header(header: 'Location', description: 'URL of the created task', schema: new OA\Schema(type: 'string'))], content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 400, description: 'Malformed JSON', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
            new OA\Response(response: 415, description: 'Unsupported media type', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ]
    )]
    public function create(Request $request): JsonResponse
    {
        $data = $this->readJson($request);
        $task = $this->taskService->create(CreateTaskRequest::fromArray($data));

        return new JsonResponse(
            $this->taskMapper->toResponse($task),
            Response::HTTP_CREATED,
            ['Location' => '/api/v1/tasks/' . $task->getId()->toRfc4122()],
        );
    }

    #[Route('/tasks', name: 'api_tasks_list', methods: ['GET'])]
    #[OA\Get(
        summary: 'List paginated tasks',
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['pending', 'in_progress', 'done'])),
            new OA\Parameter(name: 'responsible', in: 'query', required: false, schema: new OA\Schema(type: 'string'), description: 'Case-insensitive responsible filter'),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated task collection',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(property: 'pagination', ref: '#/components/schemas/Pagination'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Invalid filter', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ]
    )]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $status = $request->query->get('status');
        $responsible = $request->query->get('responsible');

        $result = $this->taskService->list(
            $page,
            $limit,
            is_string($status) ? $status : null,
            is_string($responsible) ? $responsible : null,
        );

        $items = array_map(
            fn ($task): array => $this->taskMapper->toResponse($task),
            $result['items'],
        );

        return new JsonResponse([
            'data' => $items,
            'pagination' => $result['pagination'],
        ]);
    }

    #[Route('/tasks/{id}', name: 'api_tasks_get', methods: ['GET'])]
    #[OA\Get(
        summary: 'Retrieve a task',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))],
        responses: [
            new OA\Response(response: 200, description: 'Task found', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 400, description: 'Invalid UUID', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
            new OA\Response(response: 404, description: 'Task not found', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ]
    )]
    public function get(string $id): JsonResponse
    {
        $this->validateUuid($id);
        $task = $this->taskService->find($id);

        return new JsonResponse($this->taskMapper->toResponse($task));
    }

    #[Route('/tasks/{id}', name: 'api_tasks_update', methods: ['PUT'])]
    #[OA\Put(
        summary: 'Replace a task',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/Task')),
        responses: [
            new OA\Response(response: 200, description: 'Task updated', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 400, description: 'Malformed request', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
            new OA\Response(response: 404, description: 'Task not found', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ]
    )]
    public function update(string $id, Request $request): JsonResponse
    {
        $this->validateUuid($id);
        $task = $this->taskService->find($id);
        $data = $this->readJson($request);
        $task = $this->taskService->update($task, UpdateTaskRequest::fromArray($data));

        return new JsonResponse($this->taskMapper->toResponse($task));
    }

    #[Route('/tasks/{id}', name: 'api_tasks_patch', methods: ['PATCH'])]
    #[OA\Patch(
        summary: 'Partially update a task',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string', maxLength: 255),
                new OA\Property(property: 'description', type: 'string', nullable: true),
                new OA\Property(property: 'status', type: 'string', enum: ['pending', 'in_progress', 'done']),
                new OA\Property(property: 'responsible', type: 'string', maxLength: 255),
                new OA\Property(property: 'dueDate', type: 'string', format: 'date'),
            ]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Task updated', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 400, description: 'Malformed request', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
            new OA\Response(response: 404, description: 'Task not found', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
            new OA\Response(response: 422, description: 'Validation failed', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ]
    )]
    public function patch(string $id, Request $request): JsonResponse
    {
        $this->validateUuid($id);
        $task = $this->taskService->find($id);
        $data = $this->readJson($request);
        $task = $this->taskService->patch($task, $data);

        return new JsonResponse($this->taskMapper->toResponse($task));
    }

    #[Route('/tasks/{id}', name: 'api_tasks_delete', methods: ['DELETE'])]
    #[OA\Delete(
        summary: 'Delete a task',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))],
        responses: [
            new OA\Response(response: 204, description: 'Task deleted'),
            new OA\Response(response: 400, description: 'Invalid UUID', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
            new OA\Response(response: 404, description: 'Task not found', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ]
    )]
    public function delete(string $id): JsonResponse
    {
        $this->validateUuid($id);
        $task = $this->taskService->find($id);
        $this->taskService->delete($task);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function readJson(Request $request): array
    {
        $contentType = strtolower($request->headers->get('Content-Type', ''));
        if (!str_starts_with($contentType, 'application/json') && !str_contains($contentType, '+json')) {
            throw new BadRequestException('Unsupported media type.');
        }

        $raw = $request->getContent();
        if ($raw === '') {
            throw new BadRequestException('Malformed JSON.');
        }

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestException('Malformed JSON.');
        }

        if (!is_array($data)) {
            throw new BadRequestException('Malformed JSON.');
        }

        return $data;
    }

    private function validateUuid(string $id): void
    {
        if (!Uuid::isValid($id)) {
            throw new BadRequestException('This value is not a valid UUID.');
        }
    }
}
