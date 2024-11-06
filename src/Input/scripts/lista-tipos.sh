#! /bin/bash

cat ../Objects.php | grep const | cut -d "\"" -f 2
