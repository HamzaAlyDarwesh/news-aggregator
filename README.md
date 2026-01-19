# News Aggregation Service

A production-grade news aggregation backend built with **PHP 8.2+**, **Symfony 7.4**, and **Domain-Driven Design (DDD)** principles.

This service fetches, stores, and exposes news articles from the GNews API through a clean REST API, demonstrating:
- 🏛️ Clean DDD architecture with strict layer separation
- 🔄 Idempotent synchronization logic
- 🚀 RESTful API with API Platform
- ✅ PHPStan Level 7 compliance
- 🎯 Production-ready code patterns

---

## 📋 Table of Contents

- [Quick Start](#-quick-start)
- [Features](#-features)
- [Architecture](#-architecture)
- [Setup Instructions](#-setup-instructions)
- [Usage](#-usage)
- [API Endpoints](#-api-endpoints)
- [Code Quality](#-code-quality)
- [Project Structure](#-project-structure)
- [Technical Details](#-technical-details)

---

## 🚀 Quick Start

```bash
# 1. Install dependencies
make install

# 2. Run database migration
make migrate

# 3. Sync articles from GNews
make sync-tech

# 4. Start the server
make server

# 5. Test the API
curl http://127.0.0.1:8000/api/articles
```

**That's it!** Your news aggregation service is running.

---

## ✨ Features

### Core Functionality
- ✅ **News Ingestion**: Fetch articles from GNews API with keyword, language, and date filters
- ✅ **Data Synchronization**: Idempotent sync - safe to run multiple times
- ✅ **REST API**: Browse articles with pagination, filtering, and sorting
- ✅ **Console Commands**: CLI interface for article synchronization

### Technical Excellence
- ✅ **Clean Architecture**: Domain-Driven Design with pure business logic
- ✅ **Type Safety**: Strict types throughout, PHPStan Level 7
- ✅ **Value Objects**: `Language`, `Source`, `ExternalArticleId` with validation
- ✅ **Repository Pattern**: Interface in Domain, implementation in Infrastructure
- ✅ **API Platform**: Professional REST API with JSON-LD format
- ✅ **Database Support**: SQLite (dev) or PostgreSQL (production)

---

## 🏗️ Architecture

This project follows a **layered, DDD-inspired architecture**:

```
src/
├── Domain/              # Pure business logic (framework-agnostic)
│   └── Article/
│       ├── Entity/      # Article aggregate root
│       ├── ValueObject/ # Language, Source, ExternalArticleId
│       ├── Repository/  # Repository interface
│       └── Exception/   # Domain exceptions
│
├── Application/         # Use cases and orchestration
│   └── Article/
│       ├── Command/     # SyncArticlesCommand
│       ├── Handler/     # SyncArticlesHandler (business logic)
│       └── DTO/         # Data transfer objects
│
├── Infrastructure/      # Framework and external services
│   ├── Persistence/     # Doctrine ORM implementation
│   └── External/        # GNews API client
│
└── UI/                  # User interfaces
    ├── Http/            # API Platform resources
    └── Console/         # Symfony console commands
```

**Key Principles:**
- Domain layer has **zero** dependencies on Symfony/Doctrine
- Mappers prevent framework leakage into business logic
- Repository interfaces defined in Domain, implemented in Infrastructure
- All business logic flows through Application handlers

---

## 📦 Setup Instructions

### Prerequisites

- PHP 8.2 or higher
- Composer
- SQLite (included with PHP) or PostgreSQL
- GNews API key (get free at [gnews.io](https://gnews.io/))

### Installation

#### Option 1: Using Make (Recommended)

```bash
# Complete setup in one command
make setup

# This will:
# - Install dependencies
# - Run migrations
# - Sync sample technology articles
```

#### Option 2: Manual Setup

```bash
# 1. Install dependencies
composer install

# 2. Configure environment (already done if .env.local exists)
# The project is pre-configured with SQLite

# 3. Run database migrations
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db" \
  php bin/console doctrine:migrations:migrate --no-interaction

# 4. Sync some articles
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db" \
  php bin/console app:articles:sync --keyword="technology" --lang="en"
```

### GNews API Key

The project includes a demo API key in `.env.local`. For production use, get your own key:

1. Sign up at [gnews.io](https://gnews.io/)
2. Update `GNEWS_API_KEY` in `.env.local`

---

## 📖 Usage

### Syncing Articles

#### Using Make Commands

```bash
# Sync technology news
make sync-tech

# Sync sports news
make sync-sports

# Custom sync
make sync keyword="AI" lang="en" page=3
```

#### Using Console Directly

```bash
# Basic sync
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db" \
  php bin/console app:articles:sync \
  --keyword="technology" \
  --lang="en"

# Advanced sync with all options
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db" \
  php bin/console app:articles:sync \
  --keyword="climate" \
  --lang="fr" \
  --from="2026-01-01" \
  --to="2026-01-19" \
  --page-limit=3 \
  --page-size=20
```

**Available Options:**
- `--keyword` / `-k`: Search term (e.g., "technology", "sports")
- `--lang` / `-l`: Language code (e.g., "en", "fr", "de")
- `--from`: From date (YYYY-MM-DD)
- `--to`: To date (YYYY-MM-DD)
- `--page-limit` / `-p`: Number of pages to fetch (default: 1)
- `--page-size` / `-s`: Articles per page (default: 10, max: 100)

### Starting the Server

```bash
# Using Make
make server

# Or manually
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db" \
  php -S 127.0.0.1:8000 -t public
```

Server will be available at: **http://127.0.0.1:8000**

---

## 🌐 API Endpoints

### List Articles

**GET** `/api/articles`

```bash
# Basic request
curl http://127.0.0.1:8000/api/articles

# With pagination
curl "http://127.0.0.1:8000/api/articles?page=1&itemsPerPage=10"

# Filter by language
curl "http://127.0.0.1:8000/api/articles?language=en"

# Sort by published date
curl "http://127.0.0.1:8000/api/articles?sortBy=publishedAt&sortOrder=desc"

# Combine filters
curl "http://127.0.0.1:8000/api/articles?language=en&page=1&itemsPerPage=5&sortBy=publishedAt&sortOrder=desc"
```

**Response Example:**

```json
{
  "@context": "/api/contexts/Article",
  "@id": "/api/articles",
  "@type": "Collection",
  "totalItems": 5,
  "member": [
    {
      "@id": "/api/articles/31ff41b9-5fc8-47d8-b9b6-cc2eae4229d9",
      "@type": "Article",
      "id": "31ff41b9-5fc8-47d8-b9b6-cc2eae4229d9",
      "externalId": "https://example.com/article",
      "title": "Article Title",
      "description": "Brief description...",
      "content": "Full article content...",
      "sourceName": "Example News",
      "url": "https://example.com/article",
      "imageUrl": "https://example.com/image.jpg",
      "language": "en",
      "publishedAt": "2026-01-18T12:32:16+00:00",
      "createdAt": "2026-01-19T00:39:11+00:00",
      "updatedAt": "2026-01-19T00:39:11+00:00"
    }
  ]
}
```

### Get Single Article

**GET** `/api/articles/{id}`

```bash
curl http://127.0.0.1:8000/api/articles/31ff41b9-5fc8-47d8-b9b6-cc2eae4229d9
```

**Query Parameters:**
- `page`: Page number (default: 1)
- `itemsPerPage`: Items per page (default: 20, max: 100)
- `language`: Filter by language code (e.g., "en", "fr")
- `sortBy`: Sort field (default: "publishedAt")
- `sortOrder`: Sort direction - "asc" or "desc" (default: "desc")

---

## 🔍 Code Quality

### PHPStan (Level 7)

```bash
# Using Make
make phpstan

# Or directly
vendor/bin/phpstan analyse
```

**Result:** ✅ **0 errors** at Level 7

### Standards

- ✅ **PSR-12** compliant
- ✅ **Strict types** in all files
- ✅ **Typed properties** and return types
- ✅ **No mixed types**
- ✅ **Documented exceptions**

---

## 📁 Project Structure

```
.
├── src/
│   ├── Domain/                          # Business logic (pure PHP)
│   │   └── Article/
│   │       ├── Entity/
│   │       │   └── Article.php          # Aggregate root
│   │       ├── ValueObject/
│   │       │   ├── ExternalArticleId.php
│   │       │   ├── Language.php
│   │       │   └── Source.php
│   │       ├── Repository/
│   │       │   └── ArticleRepositoryInterface.php
│   │       └── Exception/
│   │
│   ├── Application/                     # Use cases
│   │   └── Article/
│   │       ├── Command/
│   │       │   └── SyncArticlesCommand.php
│   │       ├── Handler/
│   │       │   └── SyncArticlesHandler.php
│   │       └── DTO/
│   │           └── ExternalArticleDTO.php
│   │
│   ├── Infrastructure/                  # Framework integration
│   │   ├── Persistence/Doctrine/
│   │   │   ├── Entity/
│   │   │   │   └── ArticleEntity.php    # Doctrine entity
│   │   │   ├── Mapper/
│   │   │   │   └── ArticleMapper.php
│   │   │   └── Repository/
│   │   │       └── DoctrineArticleRepository.php
│   │   └── External/GNews/
│   │       ├── GNewsClient.php
│   │       └── GNewsArticleMapper.php
│   │
│   └── UI/                              # User interfaces
│       ├── Http/
│       │   ├── ApiResource/
│       │   │   └── ArticleResource.php
│       │   └── State/
│       │       ├── ArticleItemProvider.php
│       │       └── ArticleCollectionProvider.php
│       └── Console/
│           └── SyncArticlesConsoleCommand.php
│
├── migrations/                          # Database migrations
├── config/                              # Symfony configuration
├── .env.local                           # Local environment config
├── Makefile                             # Convenience commands
├── phpstan.neon                         # PHPStan configuration
└── README.md                        # Quick setup guide
```

---

## 🔧 Technical Details

### Technology Stack

- **PHP**: 8.2+
- **Framework**: Symfony 7.4 LTS
- **API**: API Platform 4.2
- **ORM**: Doctrine ORM 3.6
- **Database**: SQLite (dev) / PostgreSQL (prod)
- **HTTP Client**: Symfony HttpClient
- **Static Analysis**: PHPStan 2.1

### Domain Model

**Article Aggregate Root:**
- Internal UUID identifier
- External ID (article URL from GNews)
- Title, description, content
- Source (value object)
- URL, image URL
- Language (value object with validation)
- Published date, created/updated timestamps

**Value Objects:**
- `Language`: Validates ISO-like language codes (e.g., "en", "fr-ca")
- `Source`: Non-empty source name
- `ExternalArticleId`: Non-empty external identifier

### Synchronization Logic

The `SyncArticlesHandler` implements idempotent synchronization:

1. Fetch articles from GNews API
2. For each article:
   - Check if exists by `externalId`
   - If new → create Article aggregate
   - If exists → compare data and update only if changed
   - If unchanged → skip
3. Persist via repository interface

**Result:** Safe to re-run multiple times without duplicates or unnecessary updates.

### Database Schema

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
    published_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
);

-- Indexes for performance
CREATE UNIQUE INDEX uniq_external_id ON articles (external_id);
CREATE INDEX idx_language ON articles (language);
CREATE INDEX idx_published_at ON articles (published_at);
```
