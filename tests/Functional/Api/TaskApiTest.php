<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TaskApiTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $connection = static::getContainer()->get('doctrine')->getConnection();
        $connection->executeStatement('DELETE FROM task');
    }

    public function testPostGetPatchPutAndDeleteTask(): void
    {
        $this->client->request('POST', '/api/v1/tasks', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode([
            'title' => 'Functional task',
            'description' => 'Initial',
            'status' => 'pending',
            'responsible' => 'Alice Smith',
            'dueDate' => '2026-12-31',
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(201);
        self::assertResponseHeaderSame('Location', '/api/v1/tasks/' . $this->responseData()['id']);
        $id = $this->responseData()['id'];

        $this->client->request('GET', '/api/v1/tasks/' . $id);
        self::assertResponseIsSuccessful();
        self::assertSame('Functional task', $this->responseData()['title']);

        $this->client->request('PATCH', '/api/v1/tasks/' . $id, server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode(['status' => 'done'], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        self::assertSame('done', $this->responseData()['status']);
        self::assertSame('Alice Smith', $this->responseData()['responsible']);

        $this->client->request('PUT', '/api/v1/tasks/' . $id, server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode([
            'title' => 'Updated task',
            'description' => null,
            'status' => 'in_progress',
            'responsible' => 'Bob Jones',
            'dueDate' => '2027-01-15',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        self::assertSame('Updated task', $this->responseData()['title']);

        $this->client->request('DELETE', '/api/v1/tasks/' . $id);
        self::assertResponseStatusCodeSame(204);

        $this->client->request('GET', '/api/v1/tasks/' . $id);
        self::assertResponseStatusCodeSame(404);
    }

    public function testListFiltersResponsibleAndStatusWithPagination(): void
    {
        foreach ([['Alice Smith', 'pending'], ['Alice Jones', 'done'], ['Bob Brown', 'pending']] as [$responsible, $status]) {
            $this->client->request('POST', '/api/v1/tasks', server: [
                'CONTENT_TYPE' => 'application/json',
            ], content: json_encode([
                'title' => 'Task for ' . $responsible,
                'status' => $status,
                'responsible' => $responsible,
                'dueDate' => '2026-12-31',
            ], JSON_THROW_ON_ERROR));
            self::assertResponseStatusCodeSame(201);
        }

        $this->client->request('GET', '/api/v1/tasks', ['status' => 'pending', 'responsible' => 'alice', 'page' => 1, 'limit' => 10]);
        self::assertResponseIsSuccessful();
        $data = $this->responseData();

        self::assertCount(1, $data['data']);
        self::assertSame(1, $data['pagination']['currentPage']);
        self::assertSame(10, $data['pagination']['itemsPerPage']);
        self::assertSame(1, $data['pagination']['totalItems']);
        self::assertSame(1, $data['pagination']['totalPages']);
    }

    public function testInvalidPayloadAndMalformedJson(): void
    {
        $this->client->request('POST', '/api/v1/tasks', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode([
            'title' => '',
            'status' => 'invalid',
            'responsible' => '',
            'dueDate' => '2026-99-99',
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(422);
        $data = $this->responseData();
        self::assertSame(422, $data['status']);
        self::assertSame('Validation failed', $data['message']);
        self::assertArrayHasKey('title', $data['errors']);
        self::assertArrayHasKey('status', $data['errors']);
        self::assertArrayHasKey('responsible', $data['errors']);

        $this->client->request('POST', '/api/v1/tasks', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: '{bad');
        self::assertResponseStatusCodeSame(400);
    }

    public function testMediaTypeUuidAndInvalidStatusFilter(): void
    {
        $this->client->request('POST', '/api/v1/tasks', server: [
            'CONTENT_TYPE' => 'text/plain',
        ], content: 'not-json');
        self::assertResponseStatusCodeSame(415);

        $this->client->request('GET', '/api/v1/tasks/not-a-uuid');
        self::assertResponseStatusCodeSame(400);

        $this->client->request('GET', '/api/v1/tasks?status=invalid');
        self::assertResponseStatusCodeSame(422);

        $this->client->request('PUT', '/api/v1/tasks/not-a-uuid', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: '{}');
        self::assertResponseStatusCodeSame(400);
    }

    public function testMethodNotAllowed(): void
    {
        $this->client->request('OPTIONS', '/api/v1/tasks');
        self::assertResponseStatusCodeSame(405);
    }

    private function responseData(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
