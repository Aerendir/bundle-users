# Supported PHP Versions
PHP_VERSIONS := 8.2 8.3 8.4 8.5 8.6
SF_VERSIONS := 6.4 7.4 8.0

# Versions (always use the lowest supported versions)
PHP_V ?= 8.2
SF_V ?= 6.4

# Helper variable to use in `docker-compose.yaml`
PHP_V_ID := $(shell echo $(PHP_V) | tr -d .)

# This value is the root folder of the library.
# It has to correspond to the name of the image in each Dockerfile:
#
#    FROM php:8.3-cli as folder-name-83
PROJECT_NAME := $(notdir $(shell pwd))

# Executables (local)
DOCKER_COMP = PROJECT_ROOT=`pwd` PHP_V=$(PHP_V) PHP_V_ID=$(PHP_V_ID) PROJECT_NAME=$(PROJECT_NAME) docker compose

# Docker containers
PHP_CONT = $(DOCKER_COMP) exec php
PHP_CONT_DEBUG = $(DOCKER_COMP) exec -e XDEBUG_MODE=debug -e XDEBUG_SESSION=1 php

# Executables
PHP_EX      = $(PHP_CONT) php
COMPOSER_EX = $(PHP_CONT) composer

# Misc
.DEFAULT_GOAL = help
.PHONY: help build start stax stop stop-v down sh composer initialize cov mut sf sync stafu gh-stack-update lowest highest $(PHP_VERSIONS) $(SF_VERSIONS)

# Icons
ICON_THICK = \033[32m\xE2\x9C\x94\033[0m
ICON_CROSS = \033[31m\xE2\x9C\x96\033[0m
ICON_WARN = \033[33m\xE2\x9A\xA0\033[0m

# If second argument is in the form `x.y` (ex. `8.2`), then use it to set `PHP_V`
ifneq ($(word 2,$(MAKECMDGOALS)),)
  ifeq ($(word 1,$(MAKECMDGOALS)),sf)
    ifeq ($(filter $(word 2,$(MAKECMDGOALS)),$(SF_VERSIONS)),)
      $(error Unsupported Symfony version "$(word 2,$(MAKECMDGOALS))". Supported versions are: $(SF_VERSIONS))
    else
      SF_V := $(word 2,$(MAKECMDGOALS))
      override MAKECMDGOALS := $(word 1,$(MAKECMDGOALS))
    endif
  else
    ifeq ($(filter $(word 2,$(MAKECMDGOALS)),$(PHP_VERSIONS)),)
      $(error Unsupported PHP version "$(word 2,$(MAKECMDGOALS))". Supported versions are: $(PHP_VERSIONS))
    else
      PHP_V := $(word 2,$(MAKECMDGOALS))
      PHP_V_ID := $(shell echo $(PHP_V) | tr -d .)
      override MAKECMDGOALS := $(word 1,$(MAKECMDGOALS))
    endif
  endif
endif

##
##Help
##====
##

help: ## Outputs this help screen
	@grep -E '(^[a-zA-Z0-9_-]+:.*?##.*$$)|(^##)' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}{printf "\033[32m%-30s\033[0m %s\n", $$1, $$2}' | sed -e 's/\[32m##/[33m/ '

cov: ## Opens the code coverage in the browser
	open var/coverage/coverage-html/index.html

mut: ## Opens the report of mutations in the browser
	open var/mutations.html

##
##Docker:

start: ## Starts the containers to run the bundle (all in detached mode - no logs). Ex.: make start 8.2
	$(MAKE) stop
	$(DOCKER_COMP) up -d
	@docker image rm bundle-users-php:current 2>/dev/null || true
	@docker tag bundle-users-php:$(PHP_V) bundle-users-php:current

stax: ## Starts, WITH XDEBUG, the containers to run the bundle (all in detached mode - no logs). Ex.: make stax 8.2
	$(MAKE) stop
	XDEBUG_MODE=debug PROJECT_ROOT=`pwd` docker compose up -d

sync: ## Brings master and the current stack up to date, and deletes the local branches whose pull request was merged.
	@# Dropping a merged stack means checking out one of its branches, which uncommitted changes would follow or block.
	@[ -z "$$(git status --porcelain --untracked-files=no)" ] || { echo "make sync needs a clean working tree: commit or stash your changes first."; exit 1; }
	git fetch --prune
	@if [ "$$(git branch --show-current)" = master ]; then git merge --ff-only origin/master; else git fetch . origin/master:master; fi
	@# gh stack syncs only the stack the current branch belongs to, and on master it would pick one of the stacks based on
	@# it. Once a whole stack is merged GitHub has deleted its branches, gh stack cannot fetch them, and the loop below
	@# deletes them instead. No `--prune`: it would delete the branches of a merged stack before the loop could drop the
	@# stack, and gh stack can drop a stack only while one of its branches exists (github/gh-stack#439).
	@if [ "$$(git branch --show-current)" != master ] && gh stack view > /dev/null 2>&1; then \
		gh stack sync || echo "gh stack could not sync the stack: if it is merged, its branches are deleted below."; \
	fi
	@# A branch is deleted only when its pull request was merged and every commit on it is already in master, compared by
	@# content and not by hash, because GitHub rebases the branches of a stack as it merges them: nothing committed after
	@# the merge is lost. A branch checked out under another name, as `gh pr checkout -b` does, is found by the branch it
	@# tracks, which git remembers after GitHub deletes it.
	@# Before the branch goes, a stack whose pull requests are all merged is dropped from gh stack's record, which keeps
	@# every stack until told otherwise: from its branch, since `gh stack unstack` acts on the stack checked out.
	@current=$$(git branch --show-current); \
	for branch in $$(git for-each-ref --format='%(refname:short)' refs/heads); do \
		[ "$$branch" = master ] && continue; \
		head=$$(git config "branch.$$branch.merge" | sed 's#^refs/heads/##'); \
		case "$$head" in ''|master) head=$$branch ;; esac; \
		[ "$$(gh pr list --head "$$head" --state merged --json number --jq length)" -gt 0 ] || continue; \
		git cherry master "$$branch" | grep -q '^+' && continue; \
		git switch -q "$$branch"; \
		if stack=$$(gh stack view --json 2> /dev/null); then \
			merged=true; \
			for member in $$(echo "$$stack" | jq -r '.branches[].name'); do \
				[ "$$(gh pr list --head "$$member" --state merged --json number --jq length)" -gt 0 ] || merged=false; \
			done; \
			[ "$$merged" = true ] && gh stack unstack --local; \
		fi; \
		git switch -q master; \
		git branch -D "$$branch"; \
	done; \
	git show-ref --verify --quiet "refs/heads/$$current" && git switch -q "$$current" || true
	@$(MAKE) --no-print-directory gh-stack-update

gh-stack-update:
	@out=$$(gh extension upgrade stack --dry-run 2> /dev/null); \
	case "$$out" in *"would have upgraded"*) \
		echo "$(ICON_WARN) gh stack        \033[33m$$(echo "$$out" | sed -E 's/.*from ([^ ]+) to ([^ ]+).*/\2 available, \1 installed/')\033[0m"; \
		echo "\033[90m  Upgrade: gh extension upgrade stack\033[0m"; \
	esac

stafu: ## Starts the containers to run the component (all in detached mode - no logs) and also syncs branches and dependencies.
	${MAKE} sync
	${MAKE} start
	${MAKE} composer c='install'

stop: ## Stops all containers for all PHP versions (using `docker compose stop`)
	for v in $(PHP_VERSIONS); do $(MAKE) stop-v PHP_V=$$v; done


down: ## Downs the docker hub (using `docker compose down`)
	$(DOCKER_COMP) down --remove-orphans -v

sh: ## Connects to the lib's main container
	$(PHP_CONT) bash

build: ## Builds the Docker images
	$(DOCKER_COMP) build --pull

initialize: ## Builds and start the containers
	$(MAKE) build PHP_V=$(PHP_V)
	$(MAKE) start PHP_V=$(PHP_V)

##
##Composer:

composer: ## Run Composer. Pass the parameter "c=" to run a given command, example: make composer c='install'
	$(eval c ?=install)
	$(COMPOSER_EX) $(c)

sf: ## Sets the Symfony version to use. Ex.: make sf 6.4
	$(COMPOSER_EX) config extra.symfony.require "^$(SF_V)"
	$(COMPOSER_EX) update

lowest: ## Updates dependencies to the lowest supported versions.
	$(COMPOSER_EX) update --prefer-lowest

highest: ## Updates dependencies to the highest supported versions.
	$(COMPOSER_EX) update

# Private commands
stop-v:
	@$(DOCKER_COMP) stop

# Avoids error `make: *** No rule to make target `8.4'.  Stop.`
$(PHP_VERSIONS):
	@true

$(SF_VERSIONS):
	@true
