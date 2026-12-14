# Food Ordering API

A RESTful web service for a food ordering system, built with Laravel 13 and PHP 8.3.
Customers can register, log in, browse restaurants and their menus, and place orders.
Restaurant users can list the orders placed with their restaurant and update their status.

## Requirements

- Docker + Docker Compose, **or**
- PHP 8.3+ (with `pdo_sqlite`) and Composer 2

## Running with Docker

```bash
docker compose up --build
```

The API is available at `http://localhost:8000/api`.
On the first start the container creates the SQLite database, runs the migrations and seeds demo data.

Run the tests inside the container:

```bash
docker compose exec app php artisan test
```

## Running locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

## Demo users

| Role       | E-mail                 | Password | Note                           |
|------------|------------------------|----------|--------------------------------|
| Customer   | customer@example.com   | password |                                |
| Restaurant | restaurant@example.com | password | Owner of "Pizza Place" (id: 1) |

Authentication uses Laravel Sanctum bearer tokens: send `Authorization: Bearer <token>` with the token returned by `/auth/login` or `/auth/register`.

## Endpoints

All routes are prefixed with `/api` (Laravel's API route convention), e.g. `POST /api/auth/login`.

| Method | Path                      | Auth       | Description                                         |
|--------|---------------------------|------------|-----------------------------------------------------|
| POST   | /auth/register            | –          | Register a new customer, returns user + token       |
| POST   | /auth/login               | –          | Log in, returns user + token                        |
| GET    | /auth/who-am-i            | any user   | The authenticated user                              |
| GET    | /restaurants              | –          | List of all restaurants                             |
| GET    | /restaurants/{id}         | –          | Restaurant details including its menu               |
| GET    | /restaurants/{id}/menu    | –          | Menu of the restaurant                              |
| POST   | /orders                   | customer   | Place an order                                      |
| GET    | /orders                   | any user   | Restaurant: orders of its restaurant(s); customer: own orders |
| GET    | /orders/{id}              | owner      | Order details with customer and items               |
| PATCH  | /orders/{id}              | restaurant | Update order status                                 |

Example order request:

```json
{
  "customerId": 1,
  "restaurantId": 1,
  "items": [
    { "itemId": 1, "quantity": 2, "specialInstructions": "No onion" },
    { "itemId": 3, "quantity": 1 }
  ]
}
```

Error responses: `401` unauthenticated, `403` not allowed, `404` not found, `409` invalid status transition, `422` validation error.

## API documentation (OpenAPI / Swagger)

The OpenAPI specification is generated from the code by [Scramble](https://scramble.dedoc.co/).

- Interactive docs (while the app is running): `http://localhost:8000/docs/api`
- Static specification: [`docs/openapi.json`](docs/openapi.json) (can also be opened in https://editor.swagger.io)

## Database

SQLite is used for simplicity (no separate database server needed). The tables are created by Laravel migrations (`database/migrations`).
The resulting SQL schema is exported to [`database/schema.sql`](database/schema.sql).

Tables: `users`, `restaurants`, `menu_items`, `orders`, `order_items` (+ Laravel/Sanctum system tables).

## Tests

```bash
php artisan test
```

- **Unit tests** (`tests/Unit`): business logic in isolation (order total calculation, status transition rules).
- **E2E tests** (`tests/Feature`): Laravel feature tests that call the endpoints through the full HTTP stack (routing, middleware, auth, validation, database) using an in-memory SQLite database.

## Design decisions

- **Roles:** a `role` column on `users` (`customer` / `restaurant`) backed by a PHP enum. Two roles did not justify a separate roles table or a permission package. Registration always creates a customer; the role cannot be set by the client. Restaurant users are created by the seeder.
- **Menu:** a restaurant's menu is the set of its `menu_items` (one-to-many); a separate `menus` table was not needed. Menu items are not shared between restaurants, since each restaurant has its own prices and descriptions.
- **Orders:** the unit price is copied into `order_items.unit_price` when the order is placed, so later menu price changes do not alter past orders. The total is calculated on the server and stored in `orders.total_price`. Prices are stored as integers (smallest currency unit).
- **`customerId` in the request body:** kept as required by the specification, but it must match the authenticated user (otherwise `403`).
- **Order items** must belong to the selected restaurant (otherwise `422`). Orders and their items are created in a database transaction.
- **Status transitions:** `received → preparing → ready → delivered`, only forward and one step at a time; anything else returns `409 Conflict`.
- **Access control:** only the restaurant owner can change an order's status; an order can be viewed by its customer or by the restaurant owner. Restaurant and menu browsing endpoints are public.
- **Service layer:** order placement lives in `OrderService` (bound to `OrderServiceInterface` in `AppServiceProvider`), keeping the controller thin and the logic testable.
- **Responses:** API Resources for a consistent JSON format; FormRequests for validation; request/response fields use camelCase as in the specification.

## What I would add with more time

- Menu management endpoints for restaurants (create/update/delete menu items)
- Order cancellation (`cancelled` status with rules)
- Pagination and filtering for the order list
- Laravel Policies instead of controller-level checks
- Rate limiting on the auth endpoints
- MySQL/PostgreSQL in Docker Compose for a production-like setup

## AI tools

I used an AI assistant (Claude) as a development aid for suggestions and code review.