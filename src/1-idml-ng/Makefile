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

FILES = model.idml2

# RULES

.PHONY : default install clean distclean all

default: php

########################################
# PHP
########################################

.PHONY : php install-php clean-php clean-target-php all-php

PHP-OUT = php
PHP-TARGET = ../Model-Test

php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${IDMT} php ${SETTINGS} ${PHP_FLAGS} -o . ${FILES}

install-php:
	@test -d ${PHP-OUT} || (echo "\n### Error: no code to be copied!\n" && exit 1)
	@echo "\n### Copying PHP code ...\n"
	@${ROOTDIR}/scripts/install_php_ng.sh ${PHP-OUT} ${PHP-TARGET}

clean-php:
	@test -d ${PHP-OUT} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-OUT} || true

clean-target-php:
	@echo "\n### Cleaning previous PHP code ...\n"
	@find ${PHP-TARGET} -name "*.php" | grep -v "Operations.php" | xargs rm -f

all-php: php clean-target-php install-php

########################################
# DOC
########################################

.PHONY : html clean-html all-html

DOC-OUT = doc

html:
	@${ITI-DATAMODEL-GEN} ${INCLUDES} ${FILES} -o ${DOC-OUT}/html -l doc --doc html

clean-html:
	@test -d ${DOC-OUT} && echo "\n### Cleaning doc ...\n" || true
	@rm -rf ${DOC-OUT} || true

all-html: clean-html html

########################################
# COMMON
########################################

distclean: clean-php clean-html
	@rm -rvf doc || true

install: install-php

all: all-php all-html
