#
# Environment
#

ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

#
# TOOLS
#

IDMT = ${ROOTDIR}/bin/iti-datamodel-tool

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

PHP-OUT = Code/php
PHP-TARGET = Php/ECore

php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${IDMT} php ${SETTINGS} ${PHP_FLAGS} -o Code ${FILES}

install-php:
	@test -d ${PHP-OUT} || (echo "\n### Error: no code to be copied!\n" && exit 1)
	@echo "\n### Copying PHP code ...\n"
	@${ROOTDIR}/scripts/install_php.sh ${PHP-OUT}/ECore/ ${PHP-TARGET}

clean-php:
	@test -d ${PHP-OUT} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-OUT} php-old || true

clean-target-php:
	@echo "\n### Cleaning previous PHP code ...\n"
	@find ${PHP-TARGET} -name "*.php" | grep -v "Operations.php" | xargs rm -f

all-php: php clean-target-php install-php

########################################
# C++
########################################

.PHONY : cpp clean-cpp

CPP-OUT = Code/cpp

cpp: clean-cpp
	@echo "\n### Generating CPP code ...\n"
	@${IDMT} c++ ${SETTINGS} ${CPP_FLAGS} -o Code ${FILES}

clean-cpp:
	@test -d ${CPP-OUT} && echo "\n### Cleaning CPP code ...\n" || true
	@rm -rf ${CPP-OUT} || true


########################################
# Ada
########################################

.PHONY : ada clean-ada

ADA-OUT = Code/ada

ada: clean-ada
	@echo "\n### Generating ADA code ...\n"
	@${IDMT} ada ${SETTINGS} ${ADA_FLAGS} -o Code ${FILES}

clean-ada:
	@test -d ${ADA-OUT} && echo "\n### Cleaning ADA code ...\n" || true
	@rm -rf ${ADA-OUT} || true


########################################
# COMMON
########################################

distclean: clean-php clean-cpp clean-ada

install: install-php

all: all-php cpp ada
