#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
echo 'round,profile,load_bind_ns,mean_ns,p95_ns,p99_ns,php_peak_bytes'
profiles=(FL09 FL10)
for ((i=0;i<12;i++)); do
    for profile in "${profiles[@]}"; do
        printf '%s,' "$i"
        php -d opcache.enable_cli=1 -d opcache.jit=off sample.php "$profile"
    done
    profiles=("${profiles[1]}" "${profiles[0]}")
done
