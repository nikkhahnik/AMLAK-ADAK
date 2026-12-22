#!/usr/bin/env bash
set -euo pipefail
network=adak-review-net
docker network create "$network"
cleanup(){ docker rm -f adak-test-wp adak-test-db >/dev/null 2>&1 || true; docker volume rm adak-review-wp >/dev/null 2>&1 || true; docker network rm "$network" >/dev/null 2>&1 || true; }
trap cleanup EXIT
docker volume create adak-review-wp
docker run -d --name adak-test-db --network "$network" -e MYSQL_ROOT_PASSWORD=fixture-root -e MYSQL_DATABASE=wordpress -e MYSQL_USER=wordpress -e MYSQL_PASSWORD=fixture-pass mariadb:11
docker run -d --name adak-test-wp --network "$network" -p 127.0.0.1:8081:80 -v adak-review-wp:/var/www/html -e WORDPRESS_DB_HOST=adak-test-db -e WORDPRESS_DB_USER=wordpress -e WORDPRESS_DB_PASSWORD=fixture-pass -e WORDPRESS_DB_NAME=wordpress wordpress:6.8-php8.2-apache
for i in $(seq 1 60); do if curl -fsS http://127.0.0.1:8081/wp-admin/install.php >/dev/null; then break; fi; sleep 2; done
wpcli(){ docker run --rm --network "$network" -v adak-review-wp:/var/www/html -e WORDPRESS_DB_HOST=adak-test-db -e WORDPRESS_DB_USER=wordpress -e WORDPRESS_DB_PASSWORD=fixture-pass -e WORDPRESS_DB_NAME=wordpress wordpress:cli wp "$@" --allow-root; }
wpcli core install --url=http://127.0.0.1:8081 --title='ADAK fixture' --admin_user=fixtureadmin --admin_password='fixture-only-password' --admin_email='fixture@example.invalid' --skip-email
docker cp wordpress/adak-theme adak-test-wp:/var/www/html/wp-content/themes/adak-theme
wpcli theme activate adak-theme
wpcli rewrite structure '/%postname%/' --hard
# No sample record after activation, and non-manager publication blocked.
wpcli eval 'if (wp_count_posts("property")->publish !== "0" && (int)wp_count_posts("property")->publish !== 0) exit(1); $id=wp_insert_user(["user_login"=>"fixtureeditor","user_pass"=>"fixture-editor-password","role"=>"editor"]); wp_set_current_user($id); $p=wp_insert_post(["post_type"=>"property","post_status"=>"publish","post_title"=>"Fixture only"],true); if(is_wp_error($p)||get_post_status($p)!=="pending") exit(2); echo "publication gate OK\n";'
page_id=$(wpcli post list --post_type=page --name=sabt-file --field=ID)
python3 tests/wordpress_smoke.py "$page_id"
wpcli eval 'global $wpdb; $table=$wpdb->prefix."adak_intake"; if((int)$wpdb->get_var("SELECT COUNT(*) FROM $table")!==2) exit(3); echo "exactly two private records\n";'
