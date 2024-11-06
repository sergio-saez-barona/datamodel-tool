ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

IGRAMMAR_TOOL = iti-grammar-tool

GRAMMAR_BASENAME = ${ROOTDIR}/src/0-ebnf/idml

GRAMMAR_FILE = ${GRAMMAR_BASENAME}.ebnf

BASENAME = $(shell basename ${GRAMMAR_BASENAME})

html:
	${IGRAMMAR_TOOL} html -f inline -o ${BASENAME}.html ${GRAMMAR_FILE}

markdown:
	${IGRAMMAR_TOOL} markdown -o ${BASENAME}.md ${GRAMMAR_FILE}

dom:
	${IGRAMMAR_TOOL} dom -o ${BASENAME}.xml ${GRAMMAR_FILE}

clean:
	@rm -rf *.html *.md *.xml images

all: clean html markdown dom
