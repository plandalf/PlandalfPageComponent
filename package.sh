#!/bin/sh
set -eu
mkdir -p dist
COPYFILE_DISABLE=1 zip -Xq dist/PlandalfPageComponent-1.0.0.zip plugin.php classes/*.php lang/*.lang README.md LICENSE CHANGELOG.md logo.png
