#!/usr/bin/env bash

if [ $# -ne 2 ] ; then
  echo "Usage:"
  echo "   $(basename $0) <src-dir> <dst-dir>"
  exit 1
fi

SRC=$1
DST=$2

OLD=${DST}-old

# Remove backup copy
test -d "${OLD}" && rm -rf "${OLD}"

test -d "${DST}" && mv "${DST}" "${OLD}"

# Copy files
mkdir ${DST}
cp -vb $(find ${SRC} -name "*.php" | grep -v "Operations.php") ${DST}/

# Check for operations
for f in $(find "${SRC}" -name "*Operations.php")
do
  b=$(basename $f)
  if [ -f "${OLD}"/${b} ] ; then
    mv -v "${OLD}"/${b} "${DST}"/${b}
  else
    mv -v $f "${DST}"/${b}
  fi
done

# Remove backup copy
# test -d "${DST}"/old && rm -rf "${DST}"/old || true
