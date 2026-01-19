# News Aggregation Service - Implementation Guide

## Architecture Overview

This project implements a clean, DDD-inspired architecture with strict layer separation:

```
src/
 ├── Domain/              # Pure business logic, framework-agnostic
 │   └── Article/
 │       ├── Entity/      # Article aggregate root
 │       ├── ValueObject/ # Language, Source, ExternalArticleId
 │       ├── Repository/  # Repository interface
 │       └── Exception/   # Domain exceptions
 │
 ├── Application/         # Use cases and orchestration
 │   └── Article/
 │       ├── Command/     # SyncArticlesCommand
 │       ├── Handler/     # SyncArticlesHandler
 │       └── DTO/         # ExternalArticleDTO
 │
 ├── Infrastructure/      # Framework and external concerns
 │   ├── Persistence/     # Doctrine implementation
 │   │   └── Doctrine/
 │   │       ├── Entity/  # ArticleEntity (mapped to DB)
 │   │       ├── Mapper/  # Domain ↔ Doctrine mapper
 │   │       └── Repository/ # DoctrineArticleRepository
 │   └── External/        # GNews API client
 │       └── GNews/
 │
 └── UI/                  # User interfaces
     ├── Http/            # API Platform resources
     │   ├── ApiResource/ # ArticleResource (API DTO)
     │   └── State/       # State providers
     └── Console/         # Console commands
```

## Setup Instructions

### Prerequisites

- Docker and Docker Compose
- PHP 8.2+ (if running locally without Docker)
- Composer
- A GNews API key (get one at https://gnews.io/)

### Installation Steps

1. **Clone and install dependencies:**

```bash
composer install
```

2. **Configure environment:**

Copy `.env` to `.env.local` and set your GNews API key:

```bash
cp .env .env.local
```

Edit `.env.local`:
```
GNEWS_API_KEY=your_actual_api_key_here
```

3. **Start the database:**

```bash
docker compose up -d database
```

Wait for the database to be ready (check with `docker compose ps`).

4. **Run migrations:**

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

5. **Start the Symfony development server:**

```bash
symfony server:start -d
```

Or use PHP's built-in server:
```bash
php -S 127.0.0.1:8000 -t public
```

## Usage

### Synchronizing Articles

The main command to fetch and sync articles from GNews:

```bash
php bin/console app:articles:sync --keyword="technology" --lang="en" --page-limit=2 --page-size=10
```

**Options:**
- `--keyword` / `-k`: Search keyword (e.g., "technology", "bitcoin")
- `--lang` / `-l`: Language code (e.g., "en", "fr", "de")
- `--from`: From date (YYYY-MM-DD format)
- `--to`: To date (YYYY-MM-DD format)
- `--page-limit` / `-p`: Number of pages to fetch (default: 1)
- `--page-size` / `-s`: Articles per page (default: 10, max: 100)

**Examples:**

```bash
# Fetch latest technology news in English
php bin/console app:articles:sync --keyword="technology" --lang="en"

# Fetch French news about climate with date range
php bin/console app:articles:sync --keyword="climate" --lang="fr" --from="2026-01-01" --to="2026-01-19"

# Fetch multiple pages
php bin/console app:articles:sync --keyword="sports" --lang="en" --page-limit=5 --page-size=20
```

### API Endpoints

#### List Articles (with pagination, filtering, sorting)

```bash
# Basic list (first 20 articles)
curl http://localhost:8000/api/articles

# With pagination
curl "http://localhost:8000/api/articles?page=2&itemsPerPage=10"

# Filter by language
curl "http://localhost:8000/api/articles?language=en"

# Sort by published date (descending by default)
curl "http://localhost:8000/api/articles?sortBy=publishedAt&sortOrder=desc"

# Combine filters
curl "http://localhost:8000/api/articles?language=en&sortBy=publishedAt&sortOrder=desc&page=1&itemsPerPage=20"
```

#### Get Single Article

```bash
curl http://localhost:8000/api/articles/{article-uuid}
```

**Response format:**

```json
{
  "id": "01936e4c-4b8e-7b42-9d8e-8a3f2c1b0a7d",
  "externalId": "https://example.com/article",
  "title": "Article Title",
  "description": "Brief description...",
  "content": "Full article content...",
  "sourceName": "Example News",
  "url": "https://example.com/article",
  "imageUrl": "https://example.com/image.jpg",
  "language": "en",
  "publishedAt": "2026-01-19T10:30:00+00:00",
  "createdAt": "2026-01-19T12:00:00+00:00",
  "updatedAt": "2026-01-19T12:00:00+00:00"
}
```

### Code Quality

Run PHPStan (level 7):

```bash
vendor/bin/phpstan analyse
```

## Key Design Decisions

### 1. Domain Layer Purity

- **No Symfony/Doctrine in Domain**: The `Domain/Article` namespace is completely framework-agnostic
- **Value Objects**: `Language`, `Source`, and `ExternalArticleId` enforce business rules
- **Aggregate Root**: `Article` controls all mutations to article state
- **Repository Interface**: Defined in Domain, implemented in Infrastructure

### 2. Idempotent Synchronization

The `SyncArticlesHandler` ensures safe re-runs:
- Uses `externalId` (article URL) as unique identifier
- Compares existing data before updating
- Only updates if content has changed
- Skips unchanged articles

### 3. Clean Separation with Mappers

- **ArticleMapper**: Converts between Domain Article ↔ Doctrine ArticleEntity
- **GNewsArticleMapper**: Converts GNews API responses → Application DTOs
- Domain objects never directly interact with external formats

### 4. API Platform Integration

- **State Providers**: Custom providers fetch from Domain repository
- **API Resources**: DTOs specifically for API responses (not Domain entities)
- **Built-in features**: Pagination, filtering, sorting via API Platform

### 5. Error Handling

- **GNews API**: Handles rate limiting (429), validation, network errors
- **Domain Exceptions**: Clear exceptions for invalid value objects
- **Logging**: Comprehensive logging throughout sync process

## Database Schema

```sql
CREATE TABLE articles (
    id VARCHAR(36) PRIMARY KEY,
    external_id VARCHAR(255) UNIQUE NOT NULL,
    title VARCHAR(500) NOT NULL,
    description TEXT NOT NULL,
    content TEXT NOT NULL,
    source_name VARCHAR(255) NOT NULL,
    url VARCHAR(1000) NOT NULL,
    image_url VARCHAR(1000),
    language VARCHAR(10) NOT NULL,
    published_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL
);

-- Indexes for performance
CREATE UNIQUE INDEX uniq_external_id ON articles (external_id);
CREATE INDEX idx_language ON articles (language);
CREATE INDEX idx_published_at ON articles (published_at);
```

## Testing (Optional)

While tests are not implemented (as per requirements), here's how you'd structure them:

```
tests/
 ├── Unit/
 │   ├── Domain/          # Test value objects, entities
 │   └── Application/     # Test handlers
 ├── Integration/
 │   └── Infrastructure/  # Test repository, API client
 └── Functional/
     └── UI/              # Test API endpoints, commands
```

## Assumptions & Trade-offs

### Assumptions
1. **External ID**: GNews doesn't provide article IDs, so we use the URL as `externalId`
2. **Language in Response**: GNews API doesn't return language in response, so we use the request parameter
3. **Single DB**: No read/write model separation (adequate for this scale)

### Trade-offs
1. **No Event Sourcing**: Direct state updates are simpler and sufficient
2. **Synchronous Sync**: No message queue (could add Symfony Messenger for async)
3. **Simple Retry**: Basic error handling, no sophisticated retry with exponential backoff
4. **No Caching**: Direct DB queries (could add Redis for hot data)

## Extending the System

### Adding New External Sources

1. Create new client in `Infrastructure/External/{SourceName}/`
2. Implement mapper to `ExternalArticleDTO`
3. Reuse existing `SyncArticlesHandler` or create source-specific handler

### Adding Search

1. Install `api-platform/elasticsearch` or Algolia bundle
2. Create indexer in Infrastructure
3. Add search endpoint using API Platform filters

### Adding Authentication

1. Install `lexik/jwt-authentication-bundle`
2. Add `security` config
3. Protect API endpoints with `@IsGranted` attributes

## Production Considerations

### Required Changes for Production

1. **Secrets Management**: Use Symfony secrets or environment variables
2. **Database**: Use connection pooling, read replicas
3. **Monitoring**: Add APM (New Relic, DataDog), logging (ELK stack)
4. **Rate Limiting**: Protect API endpoints from abuse
5. **Caching**: Add HTTP cache, Redis for frequent queries
6. **Async Processing**: Use Messenger for background sync
7. **Error Tracking**: Sentry or similar
8. **CI/CD**: Automated tests, PHPStan, deployments

### Docker Production Setup

Update `compose.yaml` for production:
- Use production PHP-FPM image
- Configure Nginx as reverse proxy
- Set up health checks
- Use named volumes for persistence
- Configure resource limits

## Troubleshooting

### Database Connection Errors

```bash
# Check if database is running
docker compose ps

# Check database logs
docker compose logs database

# Restart database
docker compose restart database
```

### GNews API Errors

- **429 Rate Limit**: Wait or upgrade API plan
- **Invalid API Key**: Check `.env.local` configuration
- **No results**: Try different keywords or broader date ranges

### PHPStan Errors

```bash
# Clear cache first
php bin/console cache:clear

# Regenerate container XML
php bin/console cache:warmup

# Run analysis
vendor/bin/phpstan analyse
```

## Contact & Support

For issues or questions, refer to the main README.md and the project repository.
