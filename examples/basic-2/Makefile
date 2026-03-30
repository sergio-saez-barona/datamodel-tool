ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

#
# DEFINES
#

DEBUG = info
SETTINGS = ${INCLUDES}

INCLUDES = #-I ${COMMONDIR}/datamodel/1-idml

# TOOLS

IDMT = ${ROOTDIR}/bin/iti-datamodel-tool
FILES = example.idml

# RULES

.PHONY : default clean all

default: php

########################################
# PHP
########################################

.PHONY : php clean-php

PHP-OUT = php

php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${IDMT} php ${SETTINGS} ${PHP_FLAGS} -o . ${FILES}

clean-php:
	@test -d ${PHP-OUT} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-OUT} || true

########################################
# C++
########################################

.PHONY : cpp clean-cpp

CPP-OUT = cpp

cpp: clean-cpp
	@echo "\n### Generating CPP code ...\n"
	@${IDMT} c++ ${SETTINGS} ${CPP_FLAGS} -o . ${FILES}

clean-cpp:
	@test -d ${CPP-OUT} && echo "\n### Cleaning CPP code ...\n" || true
	@rm -rf ${CPP-OUT} || true

########################################

clean: clean-cpp clean-php

all: cpp php