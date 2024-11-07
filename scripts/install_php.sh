#!/usr/bin/env bash

if [ $# -ne 2 ] ; then
  echo "Usage:"
  echo "   $(basename $0) <src-dir> <dst-dir>"
  exit 1
fi

SRC=$1
DST=$2

# Remove backup copy
test -d "${DST}"/old && rm -rf "${DST}"/old

test -d "${DST}"/src && mv "${DST}"/src "${DST}"/old

# Copy files
# cp "${SRC}"/composer.json "${DST}"
# cp -r "${SRC}"/src "${DST}"
cp -vb $(find ${SRC}/src/ -name "*.php") ${DST}/

# Check for operations
for f in $(find "${SRC}"/src -name "*.php")
do
  i=${f#"${SRC}"/src/}
  p="${i%.php}"
  b=$(basename $p)
  if [ -f "${DST}"/old/${b}Operations.php ] ; then
    mv -v "${DST}"/old/${b}Operations.php "${DST}"/${b}Operations.php
  elif [ -f "${SRC}"/templates/${p}Operations.php ] ; then
    mv -v "${SRC}"/templates/${p}Operations.php "${DST}"/${b}Operations.php
  fi
done

# Remove backup copy
test -d "${DST}"/old && rm -rf "${DST}"/old || true
