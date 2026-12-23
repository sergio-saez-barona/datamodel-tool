ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

CDT-DATAMODEL-TOOL = cdt-datamodel-tool generate -v ${DEBUG} ${SETTINGS}

#
# DEFINES
#

DEBUG = info
SETTINGS = ${INCLUDES}

INCLUDES = #-I ${COMMONDIR}/datamodel/1-cdml

#
# TOOLS
#

# CDT-DATAMODEL-TOOL = ${ROOTDIR}/vendor/art2kitekt/cdt-datamodel-tool/bin/cdt-datamodel-tool generate -v ${DEBUG} ${SETTINGS}
CDT-DATAMODEL-TOOL = cdt-datamodel-tool generate -v ${DEBUG} ${SETTINGS}

#
# DEFINES
#

FILES = example.cdml

# RULES

.PHONY : default check

default: php

########################################
# PHP
########################################

.PHONY : php clean-php

PHP-OUT = php

php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${CDT-DATAMODEL-TOOL} ${PHP_FLAGS} ${INCLUDES} -i ${FILES} -o ${PHP-OUT} -l php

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
	@${CDT-DATAMODEL-TOOL} ${CPP_FLAGS} ${INCLUDES} -i ${FILES} -o ${CPP-OUT} -l c++

clean-cpp:
	@test -d ${CPP-OUT} && echo "\n### Cleaning CPP code ...\n" || true
	@rm -rf ${CPP-OUT} || true

########################################

clean: clean-cpp clean-php

all: cpp php