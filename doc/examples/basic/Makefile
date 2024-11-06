ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

#
# DEFINES
#

COMMONDIR=${HOME}/GIT/ITI/a2k-mvp/servers/a2k-datamodel-server/modules

OUTDIR = code
DEBUG = info
SETTINGS = ${INCLUDES} -o ${OUTDIR}

INCLUDES =-I ${COMMONDIR}/datamodel/1-idml

JSON-FLAGS = #
IDML-FLAGS = --subpackage --generate-container

# TOOLS

A2K-STEREOTYPES = ${ROOTDIR}/bin/a2k-stereotypes

FILES = example.astd

# RULES

.PHONY : default check clean distclean all
.PHONY : idml test-idml cpp ts

default: idml

idml:
	@${A2K-STEREOTYPES} idml ${SETTINGS} ${IDML-FLAGS} ${FILES}

json:
	@${A2K-STEREOTYPES} json ${SETTINGS} ${JSON-FLAGS} ${FILES}

check:
	@${A2K-STEREOTYPES} check ${INCLUDES} ${FILES}

clean:
	@rm -rf ${OUTDIR} || true

all: clean default
