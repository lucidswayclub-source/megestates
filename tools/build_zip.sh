#!/bin/sh
# Builds dist/megestates-hostinger.zip: everything the live site needs, nothing else.
# Upload it to public_html on Hostinger and extract it there.
set -e
cd "$(dirname "$0")/.."
mkdir -p dist
rm -f dist/megestates-hostinger.zip
zip -rq -X dist/megestates-hostinger.zip \
  index.php .htaccess resort.html app css js assets \
  uploads/.htaccess uploads/seed data/.htaccess \
  -x '*.DS_Store'
echo "Built dist/megestates-hostinger.zip ($(du -h dist/megestates-hostinger.zip | cut -f1))"
