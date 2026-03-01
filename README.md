## Inventory API (Warehouses)

Simplified REST API to manage inventory across multiple warehouses with:
- Clean Architecture (Ports & Adapters) + DDD-lite domain invariants
- Transactional, concurrency-safe stock transfers (`DB::transaction` + `lockForUpdate`)
- Idempotent transfers via `idempotency_key`
- Cache-aside warehouse inventory endpoint + invalidation on transfer
- Domain event `LowStockDetected` handled by a queued listener with structured logging
- Pest test suite
- Laravel Sanctum authentication

See `ARCHITECTURE_DECISIONS.md` for the rationale and tradeoffs.

## Requirements

- Docker
- Docker Compose

## Setup

Run these commands in order (from the project root):

```bash
cd inventory-management-service
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose up -d
docker compose exec app php artisan migrate --seed
```

App: `http://localhost:8080`

## API Documentation

- **Swagger UI:** `http://localhost:8080/docs`
- **OpenAPI spec:** `http://localhost:8080/openapi.yaml`
- **Postman collection:** `postman/Inventory-API.postman_collection.json`

## Queue Worker

Domain events (e.g. `LowStockDetected`) are queued to Redis. Run the queue worker to process them:

```bash
docker compose exec app php artisan queue:work
```

## Tests

```bash
docker compose exec app ./vendor/bin/pest
```

### Testing Strategy

- **Unit tests** validate domain invariants (e.g. same-warehouse transfer rejection, over-transfer prevention).
- **Feature tests** validate HTTP boundaries, authentication, validation rules, and idempotency semantics.
- **Integration tests** validate cross-layer guarantees such as cache invalidation and queue dispatch.
- **Negative paths** are intentionally covered to reflect production risk scenarios.

## Authentication

The API uses **Laravel Sanctum** (token-based authentication). Protected endpoints require a Bearer token.

### Default Seeded User

After running:

```bash
docker compose exec app php artisan migrate --seed
```

After running migrate --seed, the following demo data will be available :

- **Email:** admin@example.com
- **Password:** password

**Warehouses:**

- ID 1 → Main Warehouse
- ID 2 → Secondary Warehouse

This ensures reviewers can test immediately without guessing IDs.

### Login

**Request:** `POST /auth/token`

```json
{
  "email": "admin@example.com",
  "password": "password",
  "device_name": "local"
}
```

**Response:**

```json
{
  "data": {
    "token": "your-generated-token",
    "token_type": "Bearer"
  }
}
```

### Usage

Include the token in the `Authorization` header for protected endpoints:

```
Authorization: Bearer <token>
```

## API Endpoints

### GET /inventory
Paginated inventory list (stocks joined with warehouses + items).

Query params:
- `warehouse_id` (int)
- `inventory_item_id` (int)
- `sku` (string)
- `name` (string, partial match)
- `page` (int)
- `per_page` (1..100)

### GET /inventory-items
Paginated inventory items list with search.

Query params:
- `q` (string, name contains)
- `min_price_cents` (int)
- `max_price_cents` (int)
- `page` (int)
- `per_page` (1..100)

### GET /warehouses/{warehouseId}/inventory
Paginated warehouse inventory (cached, cache-aside).

Query params:
- `page` (int)
- `per_page` (1..100)

### POST /stock-transfers (auth required)
Transfer stock between warehouses.

Body:
- `from_warehouse_id` (exists)
- `to_warehouse_id` (exists, different)
- `inventory_item_id` (exists)
- `quantity` (int, min 1)
- `idempotency_key` (string, nullable, unique)

Errors:
- `422` for domain invariant violations (e.g., insufficient stock / same-warehouse transfer).
