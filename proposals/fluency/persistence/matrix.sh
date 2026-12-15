#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
: "${FRAMEWORK:?}" "${EXAMPLES:?}" "${DATABASE:?}" "${PYTHON:?}"
for cli in pdo database; do
    for writer in pdo database; do
        echo "HTTP=$writer CLI/gRPC=$cli"
        (cd ../operation && F04_STORE="$cli" F04_HTTP_STORE="$writer" "$PYTHON" -B test.py)
    done
    (cd ../interaction && F04_STORE="$cli" "$PYTHON" -B journey.py)
done
php compare.php
