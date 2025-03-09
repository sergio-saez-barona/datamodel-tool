#!/usr/bin/env bash

if [ $# -ne 2 ] ; then
  echo "Usage:"
  echo "   $(basename $0) <src-dir> <dst-dir>"
  exit 1
fi

SRC="$1"
DST="$2"

# Remove backup copy
test -d ${SRC}-old && rm -rf ${SRC}-old

test -d ${DST} && mv ${DST} ${SRC}-old

# Copy files
mkdir ${DST}
cp -vb $(find ${SRC} -name "*.php") ${DST}/

# Check for operations
if [ -d ${SRC}-old ] ; then
  for f in $(find ${SRC}-old -name "*Operations.php")
  do
    b=$(basename $f)
    r=${b/Operations/}
    test -f ${DST}/$r && cp -v $f ${DST}/ || echo "Skip $b"
  done
fi

# Remove backup copy
# test -d "${DST}"/old && rm -rf "${DST}"/old || true
