# Architectural Decisions

## 1. Layered Architecture

```
Controller → Service → Repository → Model
              ↕
         CacheService (Redis)
```

**Why:** Each layer has a single responsibility. Controllers handle HTTP, Services handle business logic, Repositories handle data access. This makes each layer independently testable and replaceable.

## 2. Repository Pattern

The `ProductRepositoryInterface` abstracts all Eloquent queries behind a contract. The Service layer never touches the ORM directly.

**Trade-off:** Adds an extra layer of abstraction. Worth it here because:
- Makes the service layer testable without hitting the database
- Allows switching from Eloquent to raw queries or an external API without modifying business logic
- Centralizes all query logic in one place

## 3. Redis Usage (4 Pillars)

| Use Case | Implementation | Why |
|---|---|---|
| **Caching** | `CacheService` with cache-aside pattern | Product reads are far more frequent than writes |
| **Queues** | Event → Listener runs on `alerts` queue | Keeps stock adjustment endpoint fast |
| **Locks** | Atomic lock in `adjustStock()` | Prevents race conditions on concurrent stock changes |
| **Rate Limiting** | `RouteServiceProvider` | Protects write-heavy endpoints from abuse |

### Cache Invalidation Strategy
- **Write-through invalidation:** Every create/update/delete flushes related caches immediately
- **Tag-based flushing:** All product caches share the `products` tag for bulk invalidation
- **Short TTLs:** Low-stock lists use 2-minute TTL since they change frequently

## 4. Cache Key Management (Enum)

Cache keys are defined as a PHP enum (`CacheKey`) with methods for key building, TTL, and tagging. This eliminates magic strings and prevents cache key collisions.

## 5. Event/Listener for Stock Alerts

Used Laravel's Event system (`LowStockDetected` event → `LogLowStockAlert` listener) instead of dispatching jobs directly. Events decouple the trigger from the handler — you can add multiple listeners (email, Slack, webhook) without modifying the service.

## 6. Soft Deletes

Products use `SoftDeletes` so inventory history is preserved. Deleted products won't appear in API responses but remain in the database for auditing.

## 7. UUID Primary Keys

Products use UUIDs instead of auto-incrementing integers. This is safer for a microservice architecture where IDs may be shared across services without exposing sequential ordering.

## 8. Error Handling

All exceptions return a consistent JSON structure matching the API response format. The `Handler` class renders `ModelNotFoundException`, `ValidationException`, and generic HTTP exceptions with proper status codes.

## 9. Database Choices

- **PostgreSQL:** Chosen for its robust enum type support, advanced indexing, and strong transactional guarantees (critical for stock operations)
- **Indexes** on `status` and `stock_quantity` for filtering performance
- **`lockForUpdate()`** inside transactions for pessimistic locking on stock adjustments
