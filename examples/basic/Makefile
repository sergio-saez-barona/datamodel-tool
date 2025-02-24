	ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)

#
# DEFINES
#

OUTDIR = code
DEBUG = info
SETTINGS = ${INCLUDES} -o ${OUTDIR}

INCLUDES = #-I ${COMMONDIR}/datamodel/1-idml

# TOOLS

IDMT = ${ROOTDIR}/bin/iti-datamodel-tool
FILES = example.idml

# RULES

.PHONY : default check clean distclean all
.PHONY : php
.PHONY : clean-code

default: check # idml

php: clean
	@${IDMT} php ${SETTINGS} ${FILES}

check:
	@${IDMT} check ${INCLUDES} ${FILES}

clean:
	@rm -rf ${OUTDIR} || true

all: clean default
