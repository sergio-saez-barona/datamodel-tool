ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

#
# DEFINES
#

OUTDIR = code
DEBUG = info
SETTINGS = ${INCLUDES} -o ${OUTDIR}

INCLUDES = #-I ${COMMONDIR}/datamodel/1-idml

IDML-FLAGS = --subpackage --generate-container

# TOOLS

IDMT = ${ROOTDIR}/bin/iti-datamodel-tool

FILES = example.idml

# RULES

.PHONY : default check clean distclean all
.PHONY : idml test-idml cpp ts

default: check # idml

idml:
	@${IDMT} idml ${SETTINGS} ${IDML-FLAGS} ${FILES}

check:
	@${IDMT} check ${INCLUDES} ${FILES}

clean:
	@rm -rf ${OUTDIR} || true

all: clean default
