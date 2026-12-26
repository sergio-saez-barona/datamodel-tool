ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

# cdt-grammar-gen comes with the development dependency ssaezba/grammar-gen
GRAMMAR_GEN = ${ROOTDIR}/vendor/bin/cdt-grammar-gen

GRAMMAR_BASENAME = ${ROOTDIR}/src/0-ebnf/cdml

GRAMMAR_FILE = ${GRAMMAR_BASENAME}.ebnf

BASENAME = $(shell basename ${GRAMMAR_BASENAME})

html:
	${GRAMMAR_GEN} html -f inline -o ${BASENAME}.html ${GRAMMAR_FILE}

markdown:
	${GRAMMAR_GEN} markdown -o ${BASENAME}.md ${GRAMMAR_FILE}

dom:
	${GRAMMAR_GEN} dom -o ${BASENAME}.xml ${GRAMMAR_FILE}

clean:
	@rm -rf *.html *.md *.xml images

all: clean html markdown dom
