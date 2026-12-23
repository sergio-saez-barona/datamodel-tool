#
# Environment
#

ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

#
# TOOLS
#

IDMT = ${ROOTDIR}/bin/cdt-datamodel-tool

#
# DEFINES
#

DEBUG = info
INCLUDES = -I ${ROOTDIR}/data

SETTINGS = ${INCLUDES} # -v ${DEBUG}

# IDML

PHP_FLAGS = # --use-package-ns --no-use-root-ns --no-php-remove-code --no-php-generate-provider --php-one-line-param-list
CPP_FLAGS = # 
ADA_FLAGS = #

FILES = ../data/core-types.idml

# RULES

.PHONY : default install clean distclean all

default: php

########################################
# PHP
########################################

.PHONY : php install-php clean-php clean-target-php all-php

PHP-OUT = auto/php
# Working copy of the ssaezba/datamodel-core package (https://github.com/sergio-saez-barona/datamodel-core)
CORE-DIR = ${ROOTDIR}/../datamodel-core
PHP-TARGET = ${CORE-DIR}/src

php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${IDMT} php ${SETTINGS} ${PHP_FLAGS} -o auto ${FILES}

install-php:
	@test -d ${PHP-OUT} || (echo "\n### Error: no code to be copied!\n" && exit 1)
	@echo "\n### Copying PHP code ...\n"
	@${ROOTDIR}/scripts/merge_php.sh ${PHP-OUT}/ECore/ ${PHP-TARGET}

clean-php:
	@test -d ${PHP-OUT} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-OUT} || true

all-php: php install-php

########################################
# C++
########################################

.PHONY : cpp clean-cpp

CPP-OUT = auto/cpp

cpp: clean-cpp
	@echo "\n### Generating CPP code ...\n"
	@${IDMT} c++ ${SETTINGS} ${CPP_FLAGS} -o auto ${FILES}

clean-cpp:
	@test -d ${CPP-OUT} && echo "\n### Cleaning CPP code ...\n" || true
	@rm -rf ${CPP-OUT} || true


########################################
# Ada
########################################

.PHONY : ada clean-ada

ADA-OUT = auto/ada

ada: clean-ada
	@echo "\n### Generating ADA code ...\n"
	@${IDMT} ada ${SETTINGS} ${ADA_FLAGS} -o auto ${FILES}

clean-ada:
	@test -d ${ADA-OUT} && echo "\n### Cleaning ADA code ...\n" || true
	@rm -rf ${ADA-OUT} || true


########################################
# COMMON
########################################

distclean: 
	@echo "\n### Cleaning all generated code ...\n"
	@rm -rf auto || true

install: install-php

all: all-php cpp ada
