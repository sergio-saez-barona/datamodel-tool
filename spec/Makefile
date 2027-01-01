#
# Regenerates the code of cdt-datamodel-tool from its own specifications, with the tools themselves:
#
#   grammar/cdml.ebnf     -> ../src/Input   parser of CDML (cdt-grammar-gen, development dependency ssaezba/grammar-gen)
#   model/datamodel.cdml  -> ../src/Model   model of CDML, with its JSON serialization (bin/cdt-datamodel-tool)
#
# Run it from the root of the repository with 'composer generate' (or 'make -C spec'). The generated files are
# merged with cdt-merge-php, which keeps the hand-written ones (CdmlParser.php, the *Operations.php traits): running
# it twice must change nothing. Everything is written in auto/ first, and auto/ is removed at the end.
#
ROOTDIR = ..
CDMT = ${ROOTDIR}/bin/cdt-datamodel-tool
MERGE = ${ROOTDIR}/bin/cdt-merge-php
GRAMMAR_GEN = ${ROOTDIR}/vendor/bin/cdt-grammar-gen

GRAMMAR = grammar/cdml.ebnf
MODEL = model/datamodel.cdml

PARSER_NS = 'Ssaezba\DataModel\Input'
MODEL_NS = 'Ssaezba\DataModel\Model'
GRAMMAR_GEN_OPTS = -k 10 --ns ${PARSER_NS} --model ${MODEL_NS} --parser-code --scanner-code --model-factory

.PHONY: all model parser check model-cpp model-ada grammar-doc clean

all: model parser

# Model classes, factory and JSON writer/reader in ../src/Model
model:
	@rm -rf auto
	${CDMT} php -o auto ${MODEL}
	${CDMT} php -s json -o auto ${MODEL}
	${MERGE} auto/php/Ssaezba/DataModel/Model ${ROOTDIR}/src/Model
	@rm -rf auto

# Parser, scanner, keywords and rules in ../src/Input
parser:
	@rm -rf auto
	${GRAMMAR_GEN} generate --lang php ${GRAMMAR_GEN_OPTS} -o auto/php ${GRAMMAR}
	${MERGE} auto/php ${ROOTDIR}/src/Input
	@rm -rf auto

# Checks the specifications without generating anything
check:
	${GRAMMAR_GEN} check ${GRAMMAR}
	${CDMT} check ${MODEL}

# The model in C++ and Ada, in auto/ (to test those generators; not merged anywhere).
# model-ada stops with a reserved word error while the model has the literal 'record' (issue #22).
model-cpp:
	${CDMT} c++ -o auto ${MODEL}

model-ada:
	${CDMT} ada -o auto ${MODEL}

# Documentation of the grammar (railroad diagrams) in auto/doc
grammar-doc:
	@mkdir -p auto/doc
	${GRAMMAR_GEN} html -f inline -o auto/doc/cdml.html ${GRAMMAR}
	${GRAMMAR_GEN} markdown -o auto/doc/cdml.md ${GRAMMAR}
	${GRAMMAR_GEN} dom -o auto/doc/cdml.xml ${GRAMMAR}

clean:
	rm -rf auto
