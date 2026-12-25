#!/usr/bin/env bash
set -euo pipefail
# Automated CLI installer + Vietnamese (vi-vn) pack + sample data seeder for clean CI/CD containers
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
cp -r /tmp/language_vi/catalog/language/vi-vn /var/www/html/catalog/language/
cp -r /tmp/language_vi/admin/language/vi-vn /var/www/html/admin/language/
cp -r /tmp/language_vi/extension/opencart/catalog/language/vi-vn /var/www/html/extension/opencart/catalog/language/
cp -r /tmp/language_vi/extension/opencart/admin/language/vi-vn /var/www/html/extension/opencart/admin/language/
chown -R www-data:www-data /var/www/html
php /tmp/scripts/setup_vi_and_sample_data.php
php /tmp/scripts/setup_qa_accounts.php
