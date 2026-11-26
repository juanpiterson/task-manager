# Task Manager REST API

A Docker-first Symfony REST API for managing tasks. It uses PHP 8.4, Symfony 7.4 LTS, PostgreSQL 17, Doctrine ORM 3, Nginx, NelmioApiDoc, and PHPUnit.

The API does not include authentication, a frontend, message queues, or third-party integrations.

## 1. Prerequisites

Only Docker and Docker Compose are required on the host machine:

- Docker Engine 24 or newer
- Docker Compose v2

Do not install PHP, Composer, PostgreSQL, or Nginx directly on the host.

Verify Docker:

```bash
docker --version
docker compose version
```

## 2. Preparation Before First Run

From the project directory:

```bash
cd /home/piterson/projects/task-manager
cp .env.example .env
```

The default local values are usable without further changes:

```text
POSTGRES_DB=task_manager
POSTGRES_USER=task_manager
POSTGRES_PASSWORD=task_manager_password
```

For a shared or public environment, change `POSTGRES_PASSWORD` and `APP_SECRET` before starting the containers. `.env` and `.env.local` are ignored by Git; never commit real credentials.

The test database is named `task_manager_test`. On a fresh Docker volume, `docker/postgres/init-test-database.sql` creates it automatically during PostgreSQL initialization.

## 3. First-Time Startup

Build the PHP-FPM image, pull the Nginx/PostgreSQL images, and start all services:

```bash
docker compose up --build -d
```

On the first start, the PHP container installs Composer dependencies into the mounted project directory if they are missing, then installs Symfony bundle assets. No host PHP or Composer is required. Wait for the PostgreSQL health check and for PHP startup to finish before proceeding:

```bash
docker compose ps
docker compose logs php
```

Apply migrations:

```bash
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
```

Clear and warm application caches:

```bash
docker compose exec php php bin/console cache:clear
docker compose exec php php bin/console cache:warmup
```

The API is then available at:

- API: <http://localhost:8080/api/v1>
- Swagger UI: <http://localhost:8080/api/doc>
- OpenAPI JSON: <http://localhost:8080/api/doc.json>

## 4. Starting and Stopping

```bash
# Start existing containers
docker compose up -d

# Rebuild after Dockerfile or PHP dependency changes
docker compose up --build -d

# Show service status
docker compose ps

# Follow logs
docker compose logs -f

# Stop containers without deleting data
docker compose down

# Stop containers and delete containers/networks
docker compose down

# Delete PostgreSQL data as well (destructive)
docker compose down -v
```

## 5. Architecture and Directory Structure

```text
src/
  Controller/Api/TaskController.php
  DTO/Task/
  Entity/Task.php
  Enum/TaskStatus.php
  Exception/
  EventSubscriber/ApiExceptionSubscriber.php
  Mapper/TaskMapper.php
  Repository/TaskRepository.php
  Service/TaskService.php
config/
  packages/
  routes/
docker/
  nginx/default.conf
  php/Dockerfile
  postgres/init-test-database.sql
migrations/
tests/
  Unit/
  Functional/
docker-compose.yml
```

Controllers handle HTTP only. Services contain application logic, repositories access Doctrine, DTOs validate request data, entities store domain state, and the event subscriber produces consistent API errors.

## 6. Environment Variables

Local values are configured in `.env.example`, `.env`, `.env.test`, and Docker Compose:

| Variable | Purpose | Default |
|---|---|---|
| `APP_ENV` | Symfony environment | `dev` |
| `APP_SECRET` | Symfony application secret | local Compose default |
| `POSTGRES_DB` | Development database | `task_manager` |
| `POSTGRES_USER` | PostgreSQL username | `task_manager` |
| `POSTGRES_PASSWORD` | PostgreSQL password | `task_manager_password` |
| `DATABASE_URL` | Doctrine connection URL | PostgreSQL container hostname `db` |

The test environment uses `task_manager_test` and never writes to the development database.

## 7. Doctrine Migrations

Check migration status:

```bash
docker compose exec php php bin/console doctrine:migrations:status
```

Apply pending migrations:

```bash
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
```

Generate a migration after changing entity mappings:

```bash
docker compose exec php php bin/console doctrine:migrations:diff --no-interaction
```

Generate an empty migration:

```bash
docker compose exec php php bin/console doctrine:migrations:generate
```

Inspect all migrations:

```bash
docker compose exec php php bin/console doctrine:migrations:list
```

Do not use `doctrine:schema:update` to initialize production or Docker database schemas.

## 8. API Endpoints

All endpoints use the `/api/v1` base path.

### Create a task

```bash
curl -i -X POST http://localhost:8080/api/v1/tasks \
  -H 'Content-Type: application/json' \
  -d '{
    "title": "Prepare release",
    "description": "Create the release checklist",
    "status": "pending",
    "responsible": "John Doe",
    "dueDate": "2026-12-15"
  }'
```

### List tasks

```bash
curl 'http://localhost:8080/api/v1/tasks?page=1&limit=10'
```

Filter by status and responsible person:

```bash
curl 'http://localhost:8080/api/v1/tasks?status=pending&responsible=john&page=1&limit=10'
```

The responsible filter is case-insensitive. The collection response is:

```json
{
  "data": [],
  "pagination": {
    "currentPage": 1,
    "itemsPerPage": 10,
    "totalItems": 0,
    "totalPages": 0
  }
}
```

Pagination defaults to `page=1` and `limit=10`; the maximum limit is `100`.

### Retrieve a task

```bash
curl http://localhost:8080/api/v1/tasks/<uuid>
```

### Replace a task

```bash
curl -i -X PUT http://localhost:8080/api/v1/tasks/<uuid> \
  -H 'Content-Type: application/json' \
  -d '{
    "title": "Prepare release",
    "description": "Updated checklist",
    "status": "in_progress",
    "responsible": "Jane Doe",
    "dueDate": "2026-12-20"
  }'
```

### Partially update a task

```bash
curl -i -X PATCH http://localhost:8080/api/v1/tasks/<uuid> \
  -H 'Content-Type: application/json' \
  -d '{"status":"done"}'
```

### Delete a task

```bash
curl -i -X DELETE http://localhost:8080/api/v1/tasks/<uuid>
```

Successful GET, PUT, and PATCH requests return `200`. Creation returns `201`, deletion returns `204`, and errors use JSON status/message fields. Validation errors include an `errors` object keyed by field name.

Example validation response:

```json
{
  "status": 422,
  "message": "Validation failed",
  "errors": {
    "title": ["This value should not be blank."]
  }
}
```

## 9. Swagger/OpenAPI

Open <http://localhost:8080/api/doc>.

The Swagger UI loads the specification from <http://localhost:8080/api/doc.json>. It includes all task operations, path/query parameters, request bodies, success responses, error responses, and reusable Task/Pagination/API-error schemas.

Regenerate or inspect the specification from the PHP container:

```bash
docker compose exec php php bin/console nelmio:apidoc:dump --format=json --area=default
```

## 10. Automated Tests

On a fresh database volume, prepare the separate test schema once:

```bash
docker compose exec -e APP_ENV=test \
  -e DATABASE_URL='postgresql://task_manager:task_manager_password@db:5432/task_manager_test?serverVersion=17&charset=utf8' \
  php php bin/console doctrine:migrations:migrate --no-interaction
```

Run the complete suite:

```bash
docker compose exec php php bin/phpunit
```

Run unit tests only:

```bash
docker compose exec php php bin/phpunit --testsuite Unit
```

Run functional/API tests only:

```bash
docker compose exec php php bin/phpunit --testsuite Functional
```

The test configuration forces `APP_ENV=test` and `DATABASE_URL` to `task_manager_test`. PHPUnit deletes task rows during functional setup and does not modify development task data.

## 11. Symfony and Composer Commands

Open a shell in the PHP-FPM container:

```bash
docker compose exec php sh
```

Examples:

```bash
docker compose exec php php bin/console about
docker compose exec php php bin/console debug:router
docker compose exec php php bin/console lint:container
docker compose exec php composer install
docker compose exec php composer update
```

To inspect PostgreSQL directly:

```bash
docker compose exec db psql -U task_manager -d task_manager
docker compose exec db psql -U task_manager -d task_manager_test
```

## 12. Database Recovery and Common Issues

### A new test database is missing

On an existing PostgreSQL volume, the initialization SQL does not rerun automatically:

```bash
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d postgres -tc "SELECT 1 FROM pg_database WHERE datname='\"'\"'task_manager_test'\"'\"'" | grep -q 1 || createdb -U "$POSTGRES_USER" task_manager_test'
docker compose exec -e APP_ENV=test php php bin/console doctrine:migrations:migrate --no-interaction
```

### Port 8080 is already in use

Stop the process using port 8080 or change the published port in `docker-compose.yml`, for example:

```yaml
ports:
  - "8081:80"
```

Then use `http://localhost:8081`.

### Database does not become healthy

```bash
docker compose ps
docker compose logs db
docker compose restart db
docker compose exec db pg_isready -U task_manager -d task_manager
```

### Containers fail after changing environment variables

Recreate them:

```bash
docker compose down
docker compose up --build -d
```

### Permission issues inside `var/`

Clear generated caches and restore directory ownership if needed:

```bash
docker compose exec php rm -rf var/cache var/log
docker compose exec php mkdir -p var/cache var/log var/share
docker compose exec php chown -R www-data:www-data var
```
