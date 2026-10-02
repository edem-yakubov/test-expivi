# This module's slice of the root Makefile: run `make <target>` in this folder (test by default), or
# `make -C modules/<Name> <target>` from the project root. Targets: test, unit, integration, feature, lint, pint
# and stan. FILTER and PHP pass through, e.g. `make test FILTER=delete`.

MODULE := $(notdir $(CURDIR))
ROOT := $(abspath $(CURDIR)/../..)

.DEFAULT_GOAL := test
.PHONY: test unit integration feature lint pint stan

test unit integration feature lint pint stan:
	@$(MAKE) --no-print-directory -C "$(ROOT)" $@ MODULE=$(MODULE)
