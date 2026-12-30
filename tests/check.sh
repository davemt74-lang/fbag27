#!/usr/bin/env bash
# Run from the repository root with a directory containing the R21.3 index.html.
set -euo pipefail
baseline=${1:?Pass a directory containing the R21.3 index.html}
test -s "$baseline/index.html"
for suite in coach_tests camera_tests rec_tests_spectator rec_tests_storage; do
  node "tests/$suite.js" index.html
done
node tests/review_tests_limits.js .
node tests/rec_tests_matches.js index.html "$baseline/index.html"
node tests/review_tests_frozen.js . "$baseline"
node tests/impact_tests.js index.html "$baseline/index.html"
