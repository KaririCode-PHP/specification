#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir "$tmp"/{declarative,native,signatures,modular}
cp ./*.php ./*.tpl "$tmp/declarative/"
cp ../native/{compiler,scan}.php "$tmp/native/"
cp ../signatures/Order.php "$tmp/signatures/"
cp -R ../signatures/Orders "$tmp/signatures/"
cp ../modular/{Pricing,Adapters,Channels,Billing}.php "$tmp/modular/"
php=$(command -v php)
PATH=/nonexistent "$php" "$tmp/declarative/build.php"
diff -ru generated "$tmp/declarative/generated"
PATH=/nonexistent "$php" "$tmp/declarative/exercise.php" FL10 > "$tmp/current"
php exercise.php FL09 > "$tmp/reference"
test "$(wc -l < "$tmp/current")" -eq 1560
cmp "$tmp/reference" "$tmp/current"
echo '1500 paired cases and 60 malformed inputs passed'
echo ' ' >> "$tmp/declarative/generated/Prepare.php"
if php "$tmp/declarative/runtime.php" > "$tmp/log" 2>&1; then exit 1; fi
grep -q 'Stale quote artifact' "$tmp/log"
php "$tmp/declarative/build.php"
diff -ru generated "$tmp/declarative/generated"
php test.php
# A domain-only edit must reach both the compiled validation and the endpoint.
sed -i "s/'max'=>100/'max'=>99/" "$tmp/signatures/Orders/Line.php"
PATH=/nonexistent "$php" "$tmp/declarative/build.php"
PATH=/nonexistent "$php" -r '
require $argv[1];
$quote = Generated\Channels(new Infrastructure\Memory([1=>1250]), 1, 750);
if ($quote->cli(["100","1","0"])[0] !== 2 || $quote->cli(["99","1","0"])[0] !== 0) {
    throw new RuntimeException("Range edit lost");
}' "$tmp/declarative/runtime.php"
