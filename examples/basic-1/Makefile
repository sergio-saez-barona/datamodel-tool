ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

ITI-DATAMODEL-GEN = iti-datamodel-gen generate -v ${DEBUG} ${SETTINGS}

#
# DEFINES
#

DEBUG = info
SETTINGS = ${INCLUDES}

INCLUDES = #-I ${COMMONDIR}/datamodel/1-idml

#
# TOOLS
#

# ITI-DATAMODEL-GEN = ${ROOTDIR}/vendor/art2kitekt/iti-datamodel-gen/bin/iti-datamodel-gen generate -v ${DEBUG} ${SETTINGS}
ITI-DATAMODEL-GEN = iti-datamodel-gen generate -v ${DEBUG} ${SETTINGS}

#
# DEFINES
#

FILES = example.idml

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
	@${ITI-DATAMODEL-GEN} ${PHP_FLAGS} ${INCLUDES} -i ${FILES} -o ${PHP-OUT} -l php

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
	@${ITI-DATAMODEL-GEN} ${CPP_FLAGS} ${INCLUDES} -i ${FILES} -o ${CPP-OUT} -l c++

clean-cpp:
	@test -d ${CPP-OUT} && echo "\n### Cleaning CPP code ...\n" || true
	@rm -rf ${CPP-OUT} || true

########################################

clean: clean-cpp clean-php

all: cpp php