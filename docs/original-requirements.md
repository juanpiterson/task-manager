# Role and Objective
Act as a Senior PHP Backend Engineer specialized in PHP, Symfony, REST API design, PostgreSQL, Docker, and automated testing.

Your task is to design and implement a simple, clean, maintainable REST API for managing tasks (Tasks), using Symfony.

The project must be fully Dockerized and include interactive API documentation through Swagger UI.

Prioritize simplicity, maintainability, proper separation of concerns, and adherence to Symfony and PHP best practices.

Do not introduce unnecessary complexity, authentication mechanisms, frontend applications, or third-party integrations.

# 1. Technical Stack and Architectural Decisions
Use the following technical decisions as mandatory requirements:

- PHP: 8.4.
- Symfony: 7.4 LTS (use the latest compatible 7.4 patch release).
- Database: PostgreSQL 17.
- ORM: Doctrine ORM 3.x, using the latest compatible stable version.
- Database migrations: Doctrine Migrations.
- API documentation: NelmioApiDocBundle with Swagger UI.
- API specification: OpenAPI 3.x.
- Validation: Symfony Validator.
- Serialization: Symfony Serializer.
- Testing: PHPUnit with Symfony testing utilities.
- Dependency management: Composer.
- Web server: Nginx.
- PHP execution: PHP-FPM.
- Container orchestration: Docker Compose.
- Coding standards: PSR-12.
- PHP strict typing: declare(strict_types=1) in PHP source files whenever applicable.
Use Symfony Flex and the standard Symfony project structure.

Do not use API Platform. Implement the REST endpoints directly using Symfony controllers.

Use PHP Attributes instead of annotations wherever supported.

Do not hardcode dependency versions unnecessarily. Select compatible stable package versions and ensure they work together with the chosen Symfony version.

# 2. Application Requirements
Implement a REST API to manage Tasks.

Each task must have the following properties:

Property | Type | Requirements

id | UUID | Unique identifier, generated automatically

title | string | Required, maximum 255 characters

description | text | Optional

status | string / enum | pending, in_progress, done

responsible | string | Required, maximum 255 characters

dueDate | date | Required

createdAt | datetime | Automatically generated

updatedAt | datetime | Automatically updated
Use UUID as the primary key.

Represent status using a PHP backed enum with the following allowed values:

- pending
- in_progress
- done
Use an appropriate PostgreSQL-compatible Doctrine mapping for the enum.

Use immutable date/time objects where appropriate.

The responsible field must remain a simple string. Do not implement a User entity, authentication, authorization, or user management.

# 3. REST API Endpoints
Use the following API base path:

/api/v1

Implement these endpoints:

## Create a Task
POST /api/v1/tasks

Requirements:

- Accept a JSON request body.
- Validate all required fields.
- Generate the UUID automatically.
- Generate createdAt and updatedAt automatically.
- Return HTTP 201 Created.
- Return the created task as JSON.
- Include the resource URL in the Location response header.

## List Tasks
GET /api/v1/tasks

Requirements:

- Return a paginated collection of tasks.
- Support filtering by status.
- Support filtering by responsible.
- Support pagination through query parameters.
Example:

GET /api/v1/tasks?status=pending&responsible=John&page=1&limit=10

Default pagination:

- page = 1
- limit = 10
- maximum limit = 100
Return pagination metadata, including:

- currentPage
- itemsPerPage
- totalItems
- totalPages
Use a consistent and predictable JSON response structure.

Order results by createdAt DESC by default.

Filtering by responsible should be case-insensitive.

## Retrieve a Task
GET /api/v1/tasks/{id}

Requirements:

- Retrieve a task using its UUID.
- Return HTTP 200.
- Return HTTP 404 when the task does not exist.
- Validate UUID format.

## Update a Task
PUT /api/v1/tasks/{id}

Requirements:

- Update an existing task.
- Validate the incoming data.
- Update updatedAt automatically.
- Return HTTP 200 with the updated resource.
- Return HTTP 404 when the task does not exist.

## Partially Update a Task
PATCH /api/v1/tasks/{id}

Requirements:

- Support partial updates.
- Validate only the supplied fields while preserving the remaining values.
- Update updatedAt automatically.
- Return HTTP 200 with the updated resource.
- Return HTTP 404 when the task does not exist.

## Delete a Task
DELETE /api/v1/tasks/{id}

Requirements:

- Delete an existing task.
- Return HTTP 204 No Content.
- Return HTTP 404 when the task does not exist.

# 4. Validation and HTTP Error Handling
Implement centralized and consistent error handling.

Use Symfony Validator constraints and appropriate validation rules.

Validation requirements:

- title: required, non-empty, maximum 255 characters.
- description: optional string.
- status: must be one of the supported enum values.
- responsible: required, non-empty, maximum 255 characters.
- dueDate: required and must be a valid date in YYYY-MM-DD format.
- id: must be a valid UUID.
Use appropriate HTTP status codes:

- 200: Successful GET, PUT, and PATCH.
- 201: Resource successfully created.
- 204: Resource successfully deleted.
- 400: Malformed JSON or invalid request syntax.
- 404: Resource not found.
- 405: HTTP method not allowed.
- 415: Unsupported media type.
- 422: Validation errors.
- 500: Unexpected internal server errors.
Return errors using a consistent JSON structure.

Example validation error:

{
"status": 422,
"message": "Validation failed",
"errors": {
"title": ["This value should not be blank."],
"status": ["Invalid task status."]
}
}

Never expose stack traces, database credentials, SQL statements, or internal exception details in production responses.

# 5. Architecture and Code Organization
Use a lightweight layered architecture.

Keep controllers thin and delegate business and persistence operations to dedicated services and repositories.

Suggested structure:

src/
Controller/
Api/
TaskController.php

DTO/
Task/
CreateTaskRequest.php
UpdateTaskRequest.php
TaskResponse.php

Entity/
Task.php

Enum/
TaskStatus.php

Repository/
TaskRepository.php

Service/
TaskService.php

Exception/
ResourceNotFoundException.php

EventSubscriber/
ApiExceptionSubscriber.php

Mapper/
TaskMapper.php

Kernel.php

The structure can be adjusted when Symfony conventions or implementation details justify a better organization.

Architectural rules:

- Controllers handle HTTP requests and responses only.
- Services contain application/business logic.
- Repositories handle database access.
- DTOs represent incoming requests and outgoing API responses.
- Entities represent persisted domain data.
- Validation must be explicit and centralized where practical.
- Avoid exposing Doctrine entities directly as API responses.
- Avoid unnecessary abstractions, interfaces, factories, or design patterns.
- Use dependency injection and Symfony autowiring.
- Avoid duplicated code.
- Keep methods small, focused, and readable.

# 6. Database and Migrations
Configure PostgreSQL using Doctrine.

Requirements:

- Create the Task entity mapping.
- Generate an initial Doctrine migration.
- Include UUID primary key support.
- Include appropriate indexes for status, responsible, and dueDate where beneficial.
- Ensure the migration can be executed from inside the PHP container.
- Document how to generate future migrations.
- Do not rely on Doctrine schema update as the production database initialization mechanism.
Use environment variables for database configuration.

Provide a dedicated test database configuration so automated tests do not modify development data.

# 7. Swagger / OpenAPI Documentation
Install and configure:

- nelmio/api-doc-bundle
- Required Symfony dependencies for Swagger UI, including Twig and Asset components when necessary.
Expose the following endpoints:

- GET /api/doc: Swagger UI.
- GET /api/doc.json: OpenAPI JSON specification.
Document every API endpoint with:

- HTTP method and path.
- Description and operation summary.
- Path parameters.
- Query parameters.
- Request body schemas.
- Response schemas.
- Possible HTTP status codes.
- Example successful responses.
- Example error responses.
Include reusable OpenAPI schemas for Task, pagination metadata, and API errors where appropriate.

Ensure the Swagger UI is functional and can execute API requests against the local Docker environment.

Do not document Symfony internal routes or profiler routes as part of the public API.

# 8. Docker and Docker Compose
The entire application must run through Docker Compose.

At minimum, provide these three services:

## PHP-FPM
Requirements:

- PHP 8.4 FPM image.
- Composer installed.
- Required PHP extensions for Symfony and PostgreSQL.
- PDO PostgreSQL support.
- intl, opcache, and other necessary extensions.
- Application source mounted or copied appropriately.
- Working directory configured correctly.

## Nginx
Requirements:

- Nginx stable Alpine image.
- Serve the Symfony application through PHP-FPM.
- Configure FastCGI correctly.
- Use Symfony's public/ directory as the document root.
- Configure URL rewriting and front-controller routing.
- Expose the application on host port 8080.
- Do not expose sensitive application files.

## PostgreSQL
Requirements:

- PostgreSQL 17.
- Persistent Docker volume.
- Database name, username, and password configured through environment variables.
- Health check.
- Internal Docker network communication.
- Do not expose database ports publicly by default.

## Docker Compose
Create a docker-compose.yml file with:

- php service.
- nginx service.
- db service.
- Dedicated network.
- Persistent PostgreSQL volume.
- Appropriate service dependencies.
- PostgreSQL health check.
- Correct environment variable configuration.
The application must be accessible at:

[http://localhost:8080](http://localhost:8080)

Swagger UI must be accessible at:

[http://localhost:8080/api/doc](http://localhost:8080/api/doc)

Do not require PHP, Composer, PostgreSQL, or Nginx to be installed directly on the host machine.

All development commands must be executable through Docker Compose.

Provide a Dockerfile for PHP-FPM and an appropriate Nginx configuration file.

Include a .dockerignore file.

Do not include authentication, external services, message brokers, Redis, or additional containers unless strictly necessary.

# 9. Automated Testing
Prepare the project for automated testing using PHPUnit.

Implement:

## Unit Tests
At minimum:

- Task entity behavior where applicable.
- TaskService business logic.
- Task status validation.
- Task creation and update behavior.

## Functional / Integration Tests
Where practical, cover:

- POST /api/v1/tasks.
- GET /api/v1/tasks.
- GET /api/v1/tasks/{id}.
- PUT /api/v1/tasks/{id}.
- PATCH /api/v1/tasks/{id}.
- DELETE /api/v1/tasks/{id}.
- Filtering by status.
- Filtering by responsible.
- Pagination.
- Invalid request payloads.
- Non-existing task IDs.
Testing requirements:

- Use a dedicated test environment.
- Use a separate test database.
- Never run tests against the development database.
- Configure PHPUnit appropriately.
- Include example test fixtures or factories only if they simplify testing.
- Tests must be executable inside the PHP container.
Provide commands to run:

- All tests.
- Unit tests only.
- Functional tests only.

# 10. Environment and Configuration Files
Provide:

- .env
- .env.test
- .env.example
- .gitignore
- .dockerignore
Ensure sensitive credentials are not committed.

Use environment variables for all environment-specific settings.

Provide sensible local development defaults without introducing production security assumptions that are outside the scope of this project.

# 11. README Documentation
Create a complete README.md in English.

Include:

1. Project overview.
2. Technical stack.
3. Architecture and directory structure.
4. Prerequisites.
5. Docker installation and startup instructions.
6. Environment variable configuration.
7. How to start and stop containers.
8. How to execute Doctrine migrations.
9. How to access Swagger UI.
10. API endpoints and example requests.
11. Pagination and filtering examples.
12. How to execute PHPUnit tests.
13. How to generate new Doctrine migrations.
14. How to access the PHP container and execute Symfony console commands.
15. Troubleshooting common Docker and database issues.
All commands must be executable and consistent with the actual Docker Compose configuration.

# 12. Implementation Workflow
IMPORTANT: GitHub Copilot may have limited context and execution capabilities. Work incrementally rather than trying to generate the entire project in a single response.

Follow these phases in order:

**Phase 1 — Project Analysis and Setup**

- Inspect the current workspace.
- Determine whether it is empty or already contains a Symfony project.
- Create or adapt the Symfony 7.4 project.
- Configure Composer dependencies.
- Establish the directory structure.
- Explain the initial implementation decisions.
**Phase 2 — Docker Infrastructure**

- Create the PHP-FPM Dockerfile.
- Create the Nginx configuration.
- Create docker-compose.yml.
- Configure PostgreSQL and persistent storage.
- Verify that all three containers start successfully.
**Phase 3 — Domain and Database**

- Implement Task entity.
- Implement TaskStatus enum.
- Configure Doctrine.
- Create the initial migration.
- Verify the database connection and migration execution.
**Phase 4 — API Implementation**

- Implement DTOs.
- Implement validation.
- Implement repositories and services.
- Implement all REST endpoints.
- Implement pagination and filters.
- Implement consistent exception handling.
**Phase 5 — API Documentation**

- Install NelmioApiDocBundle.
- Configure OpenAPI.
- Document all endpoints.
- Enable Swagger UI.
- Verify the documentation is accessible.
**Phase 6 — Automated Tests**

- Configure PHPUnit.
- Implement unit tests.
- Implement functional tests.
- Verify the test database configuration.
- Execute the test suite.
**Phase 7 — Documentation and Final Verification**

- Write README.md.
- Verify all Docker services.
- Execute database migrations.
- Execute automated tests.
- Verify all API endpoints.
- Verify Swagger UI.
- Check for configuration errors and missing dependencies.

# 13. GitHub Copilot Interaction Rules
Follow these rules throughout the implementation:

1. Do not attempt to implement all phases in one response.
2. Complete one phase at a time.
3. Before moving to the next phase, summarize the files created or modified and the commands that need to be executed.
4. If terminal access is available, execute the relevant commands and verify their results instead of assuming they succeeded.
5. Do not claim that a feature works unless it has been verified.
6. If an error occurs, diagnose and fix it before continuing.
7. Do not overwrite existing files without inspecting their contents first.
8. Do not introduce dependencies without a clear technical justification.
9. Prefer Symfony-native components over third-party libraries when possible.
10. Keep implementation simple and avoid premature optimization.
11. If a technical decision conflicts with package compatibility, verify the official documentation and select the simplest compatible alternative.
12. Keep all code, comments, documentation, and API responses in English.
Start with Phase 1 only.

After completing Phase 1, stop and wait for my approval before proceeding to Phase 2.

# 14. Definition of Done
The project will be considered complete when:

- The application runs entirely through Docker Compose.
- PHP-FPM, Nginx, and PostgreSQL are running correctly.
- PostgreSQL migrations execute successfully.
- All CRUD operations work.
- Status and responsible filters work correctly.
- Pagination returns correct metadata.
- Request validation works.
- HTTP status codes are correct.
- Errors have a consistent JSON structure.
- Swagger UI is accessible and documents all endpoints.
- PHPUnit unit and functional tests execute successfully.
- README contains accurate setup and execution instructions.
- No authentication or external integrations have been introduced.
The final implementation must be a working, minimal, maintainable Symfony REST API, not merely a collection of generated code files.