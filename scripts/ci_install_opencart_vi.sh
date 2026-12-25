#!/usr/bin/env bash
set -euo pipefail

# Wait until Apache inside container responds
for i in $(seq 1 30); do
  if curl -sf http://localhost/install/index.php >/dev/null 2>&1; then
    break
  fi
  sleep 2
done

# Run OpenCart 4.0.2.3 CLI Installer against MySQL 8.0 service (db)
php /var/www/html/install/cli_install.php install \
  --username admin \
  --email qa_admin@test.vn \
  --password Admin@1234 \
  --http_server http://localhost:8080/ \
  --db_driver mysqli \
  --db_hostname db \
  --db_username oc_user \
  --db_password oc_password \
  --db_database opencart_db \
  --db_port 3306 \
  --db_prefix oc_

rm -rf /var/www/html/install

# Deploy Vietnamese (vi-vn) language pack (291 PHP files + vi-vn.png)
cp -r /tmp/language_vi/catalog/language/vi-vn /var/www/html/catalog/language/
cp -r /tmp/language_vi/admin/language/vi-vn /var/www/html/admin/language/
cp -r /tmp/language_vi/extension/opencart/catalog/language/vi-vn /var/www/html/extension/opencart/catalog/language/
cp -r /tmp/language_vi/extension/opencart/admin/language/vi-vn /var/www/html/extension/opencart/admin/language/

chown -R www-data:www-data /var/www/html

# Seed vi-vn DB tables, sample customers/orders, and isolated QA accounts
php /tmp/scripts/setup_vi_and_sample_data.php
php /tmp/scripts/setup_qa_accounts.php

# Smoke-check localized storefront
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost/index.php?route=common/home&language=vi-vn")
echo "CI OpenCart vi-vn Storefront HTTP status: ${HTTP_CODE}"
test "${HTTP_CODE}" = "200"
