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

FILES = ${ROOTDIR}/vendor/ssaezba/datamodel-core/cdml/core-types.cdml

# RULES

.PHONY : default install clean distclean all

default: php

########################################
# PHP
########################################
# The code is generated in auto/ (not versioned) to be used as a template of the
# ssaezba/datamodel-core package. It is NOT copied automatically: the hand-written
# parts of that package have to be merged manually (see scripts/merge_php.sh).

.PHONY : php clean-php

PHP-OUT = auto/php

php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${CDMT} php ${SETTINGS} ${PHP_FLAGS} -o auto ${FILES}


clean-php:
	@test -d ${PHP-OUT} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-OUT} || true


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

distclean: 
	@echo "\n### Cleaning all generated code ...\n"
	@rm -rf auto || true

install: install-php

all: all-php cpp ada
