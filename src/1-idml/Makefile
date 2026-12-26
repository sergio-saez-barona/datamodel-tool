#
# Environment
#

ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

#
# TOOLS
#

# CDT-DATAMODEL-TOOL = ${ROOTDIR}/vendor/art2kitekt/cdt-datamodel-tool/bin/cdt-datamodel-tool generate -v ${DEBUG} ${SETTINGS}
CDT-DATAMODEL-TOOL = cdt-datamodel-tool generate -v ${DEBUG} ${SETTINGS}

#
# DEFINES
#

DEBUG = info

SETTINGS =

# IDML

PHP_FLAGS = --use-package-ns --no-use-root-ns --no-php-remove-code --no-php-generate-provider --php-one-line-param-list
INCLUDES = -I ${ROOTDIR}/vendor/ssaezba/parser-support/src/Input/Parser/auto

FILES = -i model.idml

# RULES

.PHONY : default install clean distclean all

default: php

########################################
# PHP
########################################

.PHONY : php install-php clean-php clean-target-php all-php

PHP-OUT = php
PHP-TARGET = ../Model

php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${CDT-DATAMODEL-TOOL} ${PHP_FLAGS} ${INCLUDES} ${FILES} -o ${PHP-OUT} -l php

install-php:
	@test -d ${PHP-OUT} || (echo "\n### Error: no code to be copied!\n" && exit 1)
	@echo "\n### Copying PHP code ...\n"
	@${ROOTDIR}/scripts/install_php.sh ${PHP-OUT} ${PHP-TARGET}
#	@cp -vb $$(find ${PHP-OUT}/src/ -name "*.php") ${PHP-TARGET}/

clean-php:
	@test -d ${PHP-OUT} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-OUT} || true

clean-target-php:
	@echo "\n### Cleaning previous PHP code ...\n"
	@find ${PHP-TARGET} -name "*.php" | grep -v "Operations.php" | grep -v "1-idml" | xargs rm -f

all-php: php clean-target-php install-php

########################################
# C++
########################################

.PHONY : cpp clean-cpp

CPP-OUT = cpp

cpp: clean-cpp
	@echo "\n### Generating CPP code ...\n"
	@${CDT-DATAMODEL-TOOL} ${CPP_FLAGS} ${INCLUDES} ${FILES} -o ${CPP-OUT} -l c++

clean-cpp:
	@test -d ${CPP-OUT} && echo "\n### Cleaning CPP code ...\n" || true
	@rm -rf ${CPP-OUT} || true

########################################
# DOC
########################################

.PHONY : html clean-html all-html

DOC-OUT = doc

html:
	@${CDT-DATAMODEL-TOOL} ${INCLUDES} ${FILES} -o ${DOC-OUT}/html -l doc --doc html

clean-html:
	@test -d ${DOC-OUT} && echo "\n### Cleaning doc ...\n" || true
	@rm -rf ${DOC-OUT} || true

all-html: clean-html html

########################################
# COMMON
########################################

distclean: clean-php clean-cpp clean-html
	@rm -rvf doc || true

install: install-php

all: all-php all-html
