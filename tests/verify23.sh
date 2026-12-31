#!/usr/bin/env bash
set -euo pipefail
baseline=${1:?R22.2 reference directory required}
php_bin=${FBPHP:-php}
for file in *.php; do "$php_bin" -l "$file"; done
node tests/alignment221.js index.html phone.html "$baseline/index.html"
node tests/visual222.js . "$baseline"
node tests/stats222.js .
"$php_bin" tests/stats222.php .
node tests/cal222.js .
node tests/cam222.js .
node tests/gameplay23.js . "$baseline"
bash tests/check.sh "$baseline"
python3 tests/admin23.py .
"$php_bin" tests/sql23.php .
python3 -B engineering/host/test_host.py
python3 tests/unit23.py
