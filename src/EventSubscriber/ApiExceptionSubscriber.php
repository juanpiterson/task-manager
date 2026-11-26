<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Exception\BadRequestException;
use App\Exception\ResourceNotFoundException;
use App\Exception\ValidationException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onKernelException'];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $path = $event->getRequest()->getPathInfo();

        if (!str_starts_with($path, '/api/')) {
            return;
        }

        if ($exception instanceof ResourceNotFoundException) {
            $event->setResponse($this->error(Response::HTTP_NOT_FOUND, 'Resource not found'));
            return;
        }

        if ($exception instanceof ValidationException) {
            $event->setResponse(new JsonResponse([
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Validation failed',
                'errors' => $exception->getErrors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY));
            return;
        }

        if ($exception instanceof BadRequestException) {
            $status = str_contains($exception->getMessage(), 'Unsupported media')
                ? Response::HTTP_UNSUPPORTED_MEDIA_TYPE
                : Response::HTTP_BAD_REQUEST;
            $event->setResponse($this->error($status, $exception->getMessage()));
            return;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $messages = [
                404 => 'Route or resource not found',
                405 => 'HTTP method not allowed',
                415 => 'Unsupported media type',
            ];
            $event->setResponse($this->error($status, $messages[$status] ?? 'Request failed'));
            return;
        }

        $this->logger->error('Unexpected API error', ['exception' => $exception]);
        $event->setResponse($this->error(Response::HTTP_INTERNAL_SERVER_ERROR, 'Internal server error'));
    }

    private function error(int $status, string $message): JsonResponse
    {
        return new JsonResponse([
            'status' => $status,
            'message' => $message,
        ], $status);
    }
}
