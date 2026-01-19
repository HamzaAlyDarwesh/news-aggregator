# Makefile for News Aggregation Service (SQLite/No Docker version)
# For Docker-based setup, see IMPLEMENTATION.md

.PHONY: help install migrate sync sync-tech sync-sports server phpstan clear

# SQLite database URL
DB_URL = DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"

help: ## Show this help message
	@echo 'Usage: make [target]'
	@echo ''
	@echo 'Available targets:'
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "  %-20s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

install: ## Install composer dependencies
	composer install

migrate: ## Run database migrations
	$(DB_URL) php bin/console doctrine:migrations:migrate --no-interaction

sync: ## Sync articles (customize with keyword="..." lang="..." page=N)
	$(DB_URL) php bin/console app:articles:sync --keyword="$(or $(keyword),technology)" --lang="$(or $(lang),en)" --page-limit=$(or $(page),2) --page-size=10

sync-tech: ## Sync technology news (quick shortcut)
	$(DB_URL) php bin/console app:articles:sync --keyword="technology" --lang="en" --page-limit=2 --page-size=10

sync-sports: ## Sync sports news (quick shortcut)
	$(DB_URL) php bin/console app:articles:sync --keyword="sports" --lang="en" --page-limit=2 --page-size=10

server: ## Start development server on port 8000
	@echo "Starting server at http://127.0.0.1:8000"
	@echo "Press Ctrl+C to stop"
	$(DB_URL) php -S 127.0.0.1:8000 -t public

phpstan: ## Run PHPStan static analysis (level 7)
	vendor/bin/phpstan analyse

clear: ## Clear Symfony cache
	php bin/console cache:clear

setup: install migrate sync-tech ## Complete initial setup
	@echo ""
	@echo "✅ Setup complete!"
	@echo ""
	@echo "Next steps:"
	@echo "  1. Run 'make server' to start the web server"
	@echo "  2. Visit http://127.0.0.1:8000/api/articles"
	@echo "  3. Run 'make sync keyword=AI lang=en' to sync more articles"
