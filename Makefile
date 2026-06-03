SHELL := /bin/bash
.DEFAULT_GOAL := help

BACKEND_DIR := backend
FRONTEND_DIR := frontend

.PHONY: help setup dev dev-backend dev-frontend prod build test \
        lint migrate seed cache-clear key-gen console db-shell \
        docker-up docker-down docker-build docker-prod \
        clean todo

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

# === Development ===

setup: ## Full project setup (migrate + seed)
	$(MAKE) migrate
	$(MAKE) seed

dev: ## Start both backend and frontend dev servers
	$(MAKE) dev-backend &
	$(MAKE) dev-frontend &
	wait

dev-backend: ## Start PHP development server
	@echo "Starting PHP backend on http://localhost:8000 ..."
	cd $(BACKEND_DIR) && php -S localhost:8000 -t public

dev-frontend: ## Start Angular development server
	@echo "Starting Angular frontend on http://localhost:4200 ..."
	cd $(FRONTEND_DIR) && npx ng serve --proxy-config proxy.conf.json

prod: ## Build Angular for production and run PHP backend
	cd $(FRONTEND_DIR) && npx ng build --configuration production
	@echo "Build output: $(FRONTEND_DIR)/dist/travel-planner/browser/"
	@echo "Serve with: cd $(BACKEND_DIR) && php -S localhost:8000 -t public"

# === Docker ===

docker-up: ## Start Docker development environment
	docker compose up -d
	@echo "Backend: http://localhost:8000"
	@echo "Frontend: http://localhost:4200"
	@echo "Database: localhost:3306"

docker-down: ## Stop Docker development environment
	docker compose down

docker-build: ## Rebuild Docker images without cache
	docker compose build --no-cache

docker-prod: ## Start Docker production environment
	docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d

docker-logs: ## View Docker logs
	docker compose logs -f

docker-shell: ## Open shell in backend container
	docker compose exec backend sh

db-shell: ## Open MySQL shell
	docker compose exec db mysql -u root -p

# === Testing ===

test: ## Run all PHP tests
	cd $(BACKEND_DIR) && php console test

test-unit: ## Run unit tests only
	cd $(BACKEND_DIR) && php console test --type=unit

test-int: ## Run integration tests only
	cd $(BACKEND_DIR) && php console test --type=integration

# === Maintenance ===

migrate: ## Run database migrations
	cd $(BACKEND_DIR) && php migrations/migrate.php

seed: ## Seed database with demo data
	cd $(BACKEND_DIR) && php console seed

cache-clear: ## Clear all cached files
	cd $(BACKEND_DIR) && php console cache:clear

key-gen: ## Generate new JWT secret key
	cd $(BACKEND_DIR) && php console key:generate

lint: ## Check PHP syntax for all files
	find $(BACKEND_DIR) -name "*.php" -not -path "*/vendor/*" -exec php -l {} \; | grep -v "No syntax errors"

console: ## Open interactive PHP console
	cd $(BACKEND_DIR) && php -a

# === Quality ===

check: lint test ## Run all quality checks (lint + test)

clean: ## Remove temporary files
	rm -rf $(BACKEND_DIR)/storage/cache/*
	rm -rf $(BACKEND_DIR)/storage/logs/*
	rm -rf $(FRONTEND_DIR)/dist
	rm -rf $(FRONTEND_DIR)/.angular

# === Utility ===

todo: ## Show TODO/FIXME markers in code
	@grep -rn "TODO\|FIXME\|HACK\|XXX" $(BACKEND_DIR)/src $(FRONTEND_DIR)/src --include="*.php" --include="*.ts" --include="*.html" 2>/dev/null || echo "No todos found"

count: ## Count lines of code
	@echo "PHP:" && find $(BACKEND_DIR) -name "*.php" -not -path "*/vendor/*" | xargs wc -l | tail -1
	@echo "TypeScript:" && find $(FRONTEND_DIR) -name "*.ts" | xargs wc -l | tail -1
	@echo "HTML:" && find $(FRONTEND_DIR) -name "*.html" | xargs wc -l | tail -1
	@echo "SCSS:" && find $(FRONTEND_DIR) -name "*.scss" | xargs wc -l | tail -1
