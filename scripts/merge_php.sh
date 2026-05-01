#!/bin/bash

# Obtiene la ruta absoluta del directorio donde está ESTE script
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" &> /dev/null && pwd)"

# Configuración de directorios
SRC="./src"
DST="./dst"
TMPL="./tmpl"

if [ $# -ne 2 ] ; then
  echo "Usage:"
  echo "   $(basename $0) <tmpl-dir> <dst-dir>"
  exit 1
fi

TMPL=${1%/} # Elimina la barra final si existe
DST=${2%/} # Elimina la barra final si existe
OLD=${DST}-old

# Borrar la copia de seguridad anterior
test -d "${OLD}" && rm -rf "${OLD}"

# Hacer una copia de seguridad del directorio de destino actual
test -d "${DST}" && mv "${DST}" "${OLD}" || mkdir -p "${OLD}"

# Crear el directorio de destino si no existe
mkdir -p "$DST"


# Procesar los archivos de SRC (que ahora es OLD)
SRC=$OLD

# Procesar todos los archivos que están en SRC
for file_path in $(find "$SRC" -name "*.php"); do
    filename=$(basename "$file_path")
    
    if [ ! -f "$TMPL/$filename" ]; then
        # REGLA: Si está en SRC y NO en TMPL -> Copiar de SRC a DST
        cp -v "$file_path" "$DST/$filename"
    else
        # El archivo existe en ambos (SRC y TMPL)
        if [[ "$filename" == *Operations.php ]]; then
            # REGLA: Si está en ambos y acaba en Operations.php -> MERGE
            # Usamos el comando que mencionaste: merge-trait src tmpl -o dst
            $SCRIPT_DIR/merge-traits.php -o "$DST/$filename" "$file_path" "$TMPL/$filename"
        else
            # REGLA: Si está en SRC pero NO acaba en Operations.php -> Copiar de TMPL a DST
            cp -v "$TMPL/$filename" "$DST/$filename"
        fi
    fi
done

# Procesar archivos que están en TMPL pero NO en SRC
for tmpl_path in $(find "$TMPL" -name "*.php"); do
    filename=$(basename "$tmpl_path")
    
    if [ ! -f "$SRC/$filename" ]; then
        # REGLA: Si NO está en SRC -> Copiar de TMPL a DST
        cp -v "$tmpl_path" "$DST/$filename"
    fi
done

echo
echo "Archivos procesados. Creando archivo comprimido de la copia de seguridad..."
tar czf "$DST.tar.gz" -C "$OLD" .
ls -l "$DST.tar.gz"
rm -rf "$OLD"

echo "Proceso completado. Ficheros en $DST"
