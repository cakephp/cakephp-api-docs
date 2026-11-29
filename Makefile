CAKEPHP_SOURCE_DIR ?= ../cakephp
CHRONOS_SOURCE_DIR ?= ../chronos
ELASTIC_SOURCE_DIR ?= ../elastic-search
QUEUE_SOURCE_DIR ?= ../queue
AUTHENTICATION_SOURCE_DIR ?= ../authentication
AUTHORIZATION_SOURCE_DIR ?= ../authorization

BUILD_DIR ?= ./build/api
DEPLOY_DIR ?= ./website

PHP ?= php
DOCS_CACHE_DIR ?=
export DOCS_CACHE_REFRESH
COMPOSER := $(CURDIR)/composer.phar
COMPOSER_UPDATE_FLAGS := --no-plugins --no-audit --no-security-blocking --ignore-platform-reqs

.DEFAULT_GOAL := help

CAKEPHP3_RELEASES := $(shell $(PHP) bin/releases.php cakephp3)

CAKEPHP4_RELEASES := $(shell $(PHP) bin/releases.php cakephp4)

CAKEPHP5_RELEASES := $(shell $(PHP) bin/releases.php cakephp5)

CAKEPHP6_RELEASES := $(shell $(PHP) bin/releases.php cakephp6)

CHRONOS_RELEASES := $(shell $(PHP) bin/releases.php chronos)

ELASTIC_RELEASES := $(shell $(PHP) bin/releases.php elastic)

QUEUE_RELEASES := $(shell $(PHP) bin/releases.php queue)

AUTHENTICATION_RELEASES := $(shell $(PHP) bin/releases.php authentication)

AUTHORIZATION_RELEASES := $(shell $(PHP) bin/releases.php authorization)

RELEASE_GROUPS := CAKEPHP3 CAKEPHP4 CAKEPHP5 CAKEPHP6 CHRONOS ELASTIC QUEUE AUTHENTICATION AUTHORIZATION
$(foreach group,$(RELEASE_GROUPS),$(if $($(group)_RELEASES),,$(error Unable to load $(group) releases; check PHP and config/releases.php)))

# Releases share source checkouts; concurrent builds would race on git checkout.
.NOTPARALLEL:

release_version = $(word 1,$(subst |, ,$1))
release_tag = $(word 2,$(subst |, ,$1))
release_mode = $(word 3,$(subst |, ,$1))

CAKEPHP3_VERSIONS := $(foreach release,$(CAKEPHP3_RELEASES),$(call release_version,$(release)))
CAKEPHP4_VERSIONS := $(foreach release,$(CAKEPHP4_RELEASES),$(call release_version,$(release)))
CAKEPHP5_VERSIONS := $(foreach release,$(CAKEPHP5_RELEASES),$(call release_version,$(release)))
CAKEPHP6_VERSIONS := $(foreach release,$(CAKEPHP6_RELEASES),$(call release_version,$(release)))
CHRONOS_VERSIONS := $(foreach release,$(CHRONOS_RELEASES),$(call release_version,$(release)))
ELASTIC_VERSIONS := $(foreach release,$(ELASTIC_RELEASES),$(call release_version,$(release)))
QUEUE_VERSIONS := $(foreach release,$(QUEUE_RELEASES),$(call release_version,$(release)))
AUTHENTICATION_VERSIONS := $(foreach release,$(AUTHENTICATION_RELEASES),$(call release_version,$(release)))
AUTHORIZATION_VERSIONS := $(foreach release,$(AUTHORIZATION_RELEASES),$(call release_version,$(release)))

.PHONY: help clean deploy install \
	build-cakephp3-all build-cakephp4-all build-cakephp5-all build-cakephp6-all \
	build-chronos-all build-elastic-all build-queue-all \
	build-authentication-all build-authorization-all \
	$(foreach version,$(CAKEPHP3_VERSIONS),build-cakephp-$(version)) \
	$(foreach version,$(CAKEPHP4_VERSIONS),build-cakephp-$(version)) \
	$(foreach version,$(CAKEPHP5_VERSIONS),build-cakephp-$(version)) \
	$(foreach version,$(CAKEPHP6_VERSIONS),build-cakephp-$(version)) \
	$(foreach version,$(CHRONOS_VERSIONS),build-chronos-$(version)) \
	$(foreach version,$(ELASTIC_VERSIONS),build-elastic-$(version)) \
	$(foreach version,$(QUEUE_VERSIONS),build-queue-$(version)) \
	$(foreach version,$(AUTHENTICATION_VERSIONS),build-authentication-$(version)) \
	$(foreach version,$(AUTHORIZATION_VERSIONS),build-authorization-$(version))

help:
	@echo "CakePHP API Documentation generator"
	@echo "-----------------------------------"
	@echo ""
	@echo "Tasks:"
	@echo ""
	@echo " clean"
	@echo "   Clean the build and deploy output directories."
	@echo " install"
	@echo "   Install this project's Composer dependencies."
	@echo " deploy"
	@echo "   Move built release directories from $(BUILD_DIR) into $(DEPLOY_DIR)."
	@echo " build-cakephp-<version>"
	@echo "   Versions: $(CAKEPHP3_VERSIONS) $(CAKEPHP4_VERSIONS) $(CAKEPHP5_VERSIONS) $(CAKEPHP6_VERSIONS)"
	@echo " build-chronos-<version>"
	@echo "   Versions: $(CHRONOS_VERSIONS)"
	@echo " build-elastic-<version>"
	@echo "   Versions: $(ELASTIC_VERSIONS)"
	@echo " build-queue-<version>"
	@echo "   Versions: $(QUEUE_VERSIONS)"
	@echo " build-authentication-<version>"
	@echo "   Versions: $(AUTHENTICATION_VERSIONS)"
	@echo " build-authorization-<version>"
	@echo "   Versions: $(AUTHORIZATION_VERSIONS)"
	@echo " build-cakephp3-all build-cakephp4-all build-cakephp5-all build-cakephp6-all"
	@echo " build-chronos-all build-elastic-all build-queue-all"
	@echo " build-authentication-all build-authorization-all"
	@echo ""
	@echo "Variables:"
	@echo ""
	@echo " CAKEPHP_SOURCE_DIR        Location of the CakePHP clone."
	@echo " CHRONOS_SOURCE_DIR       Location of the Chronos clone."
	@echo " ELASTIC_SOURCE_DIR       Location of the elastic-search clone."
	@echo " QUEUE_SOURCE_DIR         Location of the queue clone."
	@echo " AUTHENTICATION_SOURCE_DIR Location of the authentication clone."
	@echo " AUTHORIZATION_SOURCE_DIR  Location of the authorization clone."
	@echo " BUILD_DIR                Output directory. Default: $(BUILD_DIR)"
	@echo " DOCS_CACHE_DIR           Optional cache directory for completed release builds."
	@echo " DOCS_CACHE_REFRESH       Change this value to refresh cached dependency resolution."
	@echo " DEPLOY_DIR               Deployment directory. Default: $(DEPLOY_DIR)"
	@echo ""
	@echo "NOTE: Source directories will have their checkout branch changed."
	@echo "      Make sure all working directories are clean."

clean:
	rm -rf $(DEPLOY_DIR)
	rm -rf $(BUILD_DIR)

$(DEPLOY_DIR):
	mkdir -p $(DEPLOY_DIR)

deploy: $(DEPLOY_DIR)
	@test -d "$(BUILD_DIR)" || { echo "Build directory $(BUILD_DIR) does not exist."; exit 1; }
	for release_dir in $(BUILD_DIR)/*; do \
		[ -e "$$release_dir" ] || continue; \
		release="$$(basename "$$release_dir")"; \
		rm -rf "$(DEPLOY_DIR)/$$release"; \
		mv "$$release_dir" "$(DEPLOY_DIR)/"; \
	done

composer.phar:
	curl -sS https://getcomposer.org/installer | php

install: vendor/autoload.php

vendor/autoload.php: composer.json composer.lock composer.phar
	$(PHP) $(COMPOSER) install

define build_docs
build-$(1)-$(5): install
	sh bin/build-release.sh "$(PHP)" "$(COMPOSER)" "$($(2))" "$(BUILD_DIR)/$(3)/$(5)" \
		"$(4)" "$(5)" "$(6)" "$(7)" "$(COMPOSER_UPDATE_FLAGS)" "$(DOCS_CACHE_DIR)"
endef

build-cakephp3-all: $(foreach version,$(CAKEPHP3_VERSIONS),build-cakephp-$(version))
build-cakephp4-all: $(foreach version,$(CAKEPHP4_VERSIONS),build-cakephp-$(version))
build-cakephp5-all: $(foreach version,$(CAKEPHP5_VERSIONS),build-cakephp-$(version))
build-cakephp6-all: $(foreach version,$(CAKEPHP6_VERSIONS),build-cakephp-$(version))
build-chronos-all: $(foreach version,$(CHRONOS_VERSIONS),build-chronos-$(version))
build-elastic-all: $(foreach version,$(ELASTIC_VERSIONS),build-elastic-$(version))
build-queue-all: $(foreach version,$(QUEUE_VERSIONS),build-queue-$(version))
build-authentication-all: $(foreach version,$(AUTHENTICATION_VERSIONS),build-authentication-$(version))
build-authorization-all: $(foreach version,$(AUTHORIZATION_VERSIONS),build-authorization-$(version))

$(foreach release,$(CAKEPHP3_RELEASES),$(eval $(call build_docs,cakephp,CAKEPHP_SOURCE_DIR,cakephp,cakephp3,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
$(foreach release,$(CAKEPHP4_RELEASES),$(eval $(call build_docs,cakephp,CAKEPHP_SOURCE_DIR,cakephp,cakephp4,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
$(foreach release,$(CAKEPHP5_RELEASES),$(eval $(call build_docs,cakephp,CAKEPHP_SOURCE_DIR,cakephp,cakephp5,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
$(foreach release,$(CAKEPHP6_RELEASES),$(eval $(call build_docs,cakephp,CAKEPHP_SOURCE_DIR,cakephp,cakephp6,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
$(foreach release,$(CHRONOS_RELEASES),$(eval $(call build_docs,chronos,CHRONOS_SOURCE_DIR,chronos,chronos,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
$(foreach release,$(ELASTIC_RELEASES),$(eval $(call build_docs,elastic,ELASTIC_SOURCE_DIR,elastic-search,elastic,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
$(foreach release,$(QUEUE_RELEASES),$(eval $(call build_docs,queue,QUEUE_SOURCE_DIR,queue,queue,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
$(foreach release,$(AUTHENTICATION_RELEASES),$(eval $(call build_docs,authentication,AUTHENTICATION_SOURCE_DIR,authentication,authentication,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
$(foreach release,$(AUTHORIZATION_RELEASES),$(eval $(call build_docs,authorization,AUTHORIZATION_SOURCE_DIR,authorization,authorization,$(call release_version,$(release)),$(call release_tag,$(release)),$(call release_mode,$(release)))))
