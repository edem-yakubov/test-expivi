# Shortcuts for the QA gates. Commands run in the Sail containers (start them with `vendor/bin/sail up -d`); add
# PHP=php to run them on the host instead. MODULE=<Name> scopes test, unit, integration, feature, lint, pint and
# stan to one module, and so does running `make <target>` inside modules/<Name>.

PHP ?= vendor/bin/sail php
MODULES := $(notdir $(wildcard modules/*))

ifneq ($(MODULE),)
ifeq ($(wildcard modules/$(MODULE)/.),)
$(error No module modules/$(MODULE). Modules: $(MODULES))
endif
endif

# What lint, pint and stan look at: the whole project, or the module
SCOPE := $(if $(MODULE),modules/$(MODULE))

.DEFAULT_GOAL := help
.PHONY: help test unit integration feature lint pint stan ci

help: ## List the targets
	@echo 'Usage: make <target> [MODULE=<Name>] [FILTER=<test name pattern>] [PHP=php]'
	@echo
	@awk 'BEGIN {FS = ":.*## "} /^[a-z]+:.*## / {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}' $(firstword $(MAKEFILE_LIST))
	@echo
	@echo 'Modules: $(MODULES)'

test: ## Run the tests
	$(PHP) artisan config:clear --quiet
	$(PHP) artisan test --compact $(if $(MODULE),modules/$(MODULE)/Tests) $(if $(FILTER),--filter='$(FILTER)')

unit: ## Run the Unit suite
integration: ## Run the Integration suite
feature: ## Run the Feature suite

unit: SUITE := Unit
integration: SUITE := Integration
feature: SUITE := Feature

# A module may not have every suite (Comment has no integration tests): that is reported, not run
unit integration feature:
	@if [ -n "$(MODULE)" ] && [ -z "$$(ls -A "modules/$(MODULE)/Tests/$(SUITE)" 2>/dev/null)" ]; then \
		echo "modules/$(MODULE) has no $(SUITE) tests"; \
	else \
		$(PHP) artisan config:clear --quiet && \
		$(PHP) artisan test --compact $(if $(MODULE),modules/$(MODULE)/Tests/$(SUITE),--testsuite=$(SUITE)) $(if $(FILTER),--filter='$(FILTER)'); \
	fi

lint: ## Check the code style without changing files, as CI does: ECS layout rules, then Pint
	$(PHP) vendor/bin/ecs check --no-progress-bar $(SCOPE)
	$(PHP) vendor/bin/pint --test $(SCOPE)

# Twice: Pint's indentation can push a line over the limit, and splitting a long list exposes chains to split.
# ECS fails while a line it can't shorten is left ("-" carries on to Pint); make lint then lists what remains.
pint: ## Fix the code style: ECS layout rules (chained calls, line length), then Pint
	-$(PHP) vendor/bin/ecs check --fix --no-progress-bar $(SCOPE)
	$(PHP) vendor/bin/pint $(SCOPE)
	-$(PHP) vendor/bin/ecs check --fix --no-progress-bar $(SCOPE)
	$(PHP) vendor/bin/pint $(SCOPE)

stan: ## Static analysis (Larastan, level 8)
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G $(SCOPE)

ci: lint stan test ## Everything CI runs: lint, stan and test
