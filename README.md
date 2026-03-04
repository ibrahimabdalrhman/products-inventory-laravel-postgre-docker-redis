# Inventory Service API

A RESTful microservice for managing products and their stock levels, built with Laravel 10, PostgreSQL, and Redis.

## Tech Stack

| Technology | Purpose |
|---|---|
| PHP 8.1+ | Runtime |
| Laravel 10 | Framework |
| PostgreSQL 16 | Primary database |
| Redis 7 | Caching, queues, rate limiting, distributed locks |
| Docker | Containerized development environment |

## Quick Start

### Prerequisites
- Docker & Docker Compose installed

### Setup

```bash
# 1. Clone the repository
git clone https://github.com/ibrahimabdalrhman/products-inventory-laravel-postgre-docker-redis && cd inventory-service

# 2. Copy environment file
cp .env.example .env

# 3. Start Docker containers
docker compose up -d

# 4. Install dependencies
docker compose exec app composer install

# 5. Generate application key
docker compose exec app php artisan key:generate

# 6. Run migrations
docker compose exec app php artisan migrate

# 7. Seed sample data (optional)
docker compose exec app php artisan db:seed --class=ProductSeeder
```

The API will be available at `http://localhost:8000/api`

### Running Tests

```bash
docker compose exec app php artisan test
```

### Queue Worker (for low stock alerts)

```bash
docker compose exec app php artisan queue:work redis --queue=alerts
```

## API Endpoints

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/products` | List all products (cursor pagination) |
| `GET` | `/api/products/{id}` | Get single product |
| `POST` | `/api/products` | Create new product |
| `PUT` | `/api/products/{id}` | Update product |
| `DELETE` | `/api/products/{id}` | Soft delete product |
| `POST` | `/api/products/{id}/stock` | Adjust stock (increment/decrement) |
| `GET` | `/api/products/low-stock` | List products below threshold |

## Response Format

All responses follow a consistent JSON structure:

```json
{
  "success": true,
  "meta": "",
  "data": { ... },
  "pagination": { ... }
}
```

## Request Examples

### Create Product
```bash
curl -X POST http://localhost:8000/api/products \
  -H "Content-Type: application/json" \
  -d '{
    "sku": "LAPTOP-001",
    "name": "Gaming Laptop",
    "description": "High-performance laptop",
    "price": 1299.99,
    "stock_quantity": 50,
    "low_stock_threshold": 5,
    "status": "active"
  }'
```

### Adjust Stock
```bash
curl -X POST http://localhost:8000/api/products/{id}/stock \
  -H "Content-Type: application/json" \
  -d '{
    "type": "decrement",
    "quantity": 3
  }'
```

### List Low Stock
```bash
curl http://localhost:8000/api/products/low-stock?limit=10
```

## Rate Limiting

| Endpoint | Limit | Backed By |
|---|---|---|
| General API | 60 requests/minute | Redis |
| Stock adjustments | 30 requests/minute | Redis |

## Architecture

See [ARCHITECTURE.md](ARCHITECTURE.md) for detailed architectural decisions.
