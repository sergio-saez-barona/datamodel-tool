#
# DEFINES
#

.PHONY : default check php html install distclean

# GRAMMAR

IGRAMMAR_TOOL = cdt-grammar-gen
GRAMMAR_FILE = idml.ebnf

PARSER_NS = 'Ssaezba\DataModel\Input'
MODEL_NS = 'Ssaezba\DataModel\Model'

IGRAMMAR_OPTS = -k 10 --ns ${PARSER_NS} --model ${MODEL_NS} --parser-code --scanner-code --model-factory

#
# RULES
#

default: php

########################################
# PHP
########################################

.PHONY : php install-php clean-php all-php

PHP-OUT = auto/php
PHP-TARGET = ../Input

php: clean-php
	${IGRAMMAR_TOOL} generate --lang php ${IGRAMMAR_OPTS} -o ${PHP-OUT} ${GRAMMAR_FILE}

install-php:
	@test -d ${PHP-OUT} || (echo "\n### Error: no code to be copied!\n" && exit 1)
	@echo "\n### Copying PHP code ...\n"
	@cp -vb $$(find ${PHP-OUT}/ -name "*.php") ${PHP-TARGET}/

clean-php:
	@test -d ${PHP-OUT} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-OUT} || true


all-php: php install-php

########################################
# COMMON
########################################

check:
	${IGRAMMAR_TOOL} check ${GRAMMAR_FILE}

html:
	${IGRAMMAR_TOOL} html -o doc.html ${GRAMMAR_FILE}

clean-html:
	@rm -rf doc || true

distclean: clean-php clean-html

