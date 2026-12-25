#
# Environment
#

ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

#
# TOOLS
#

CDMT = ${ROOTDIR}/bin/cdt-datamodel-tool

#
# DEFINES
#

DEBUG = info
# The CDML models published by the installed packages (cdml/ directories) are found automatically
INCLUDES =

SETTINGS = ${INCLUDES} # -v ${DEBUG}

# CDML

PHP_FLAGS = # --use-package-ns --no-use-root-ns --no-php-remove-code --no-php-generate-provider --php-one-line-param-list
CPP_FLAGS = # 
ADA_FLAGS = #

FILES = model.cdml

# RULES

.PHONY : default install clean distclean all

default: php

########################################
# PHP
########################################

.PHONY : php install-php clean-php clean-target-php all-php

PHP-OUT = auto/php
PHP-TARGET = ../Model

php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${CDMT} php ${SETTINGS} ${PHP_FLAGS} -o auto ${FILES}

install-php:
	@test -d ${PHP-OUT} || (echo "\n### Error: no code to be copied!\n" && exit 1)
	@echo "\n### Copying PHP code ...\n"
	@${ROOTDIR}/scripts/install_php_ng.sh ${PHP-OUT} ${PHP-TARGET}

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

CPP-OUT = auto/cpp

cpp: clean-cpp
	@echo "\n### Generating CPP code ...\n"
	@${CDMT} c++ ${SETTINGS} ${CPP_FLAGS} -o auto ${FILES}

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
	@${CDMT} ada ${SETTINGS} ${ADA_FLAGS} -o auto ${FILES}

clean-ada:
	@test -d ${ADA-OUT} && echo "\n### Cleaning ADA code ...\n" || true
	@rm -rf ${ADA-OUT} || true


########################################
# COMMON
########################################

distclean: clean-php clean-cpp clean-ada

install: install-php

all: all-php cpp ada
