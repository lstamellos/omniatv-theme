#!/bin/bash
# A throwaway WordPress (SQLite) with this theme and test content.
# usage: setup.sh <new directory> [port]   then: php -S localhost:<port> -t <directory>
set -euo pipefail
dir=$1; port=${2:-8089}
theme=$(cd "$(dirname "$0")/../.." && pwd)
tmp=$(mktemp -d)
curl -sSfL -o "$tmp/wp.zip" https://downloads.wordpress.org/release/el/latest.zip
curl -sSfL -o "$tmp/sqlite.zip" https://downloads.wordpress.org/plugin/sqlite-database-integration.zip
mkdir -p "$(dirname "$dir")"
unzip -q "$tmp/wp.zip" -d "$tmp" && mv "$tmp/wordpress" "$dir"
unzip -q "$tmp/sqlite.zip" -d "$dir/wp-content/plugins"
cp "$dir/wp-content/plugins/sqlite-database-integration/db.copy" "$dir/wp-content/db.php"
cat > "$dir/wp-config.php" <<PHP
<?php
define( 'DB_NAME', 'wp' ); define( 'DB_USER', 'x' ); define( 'DB_PASSWORD', 'x' ); define( 'DB_HOST', 'localhost' );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'WP_DEVELOPMENT_MODE', 'theme' );
\$table_prefix = 'wp_';
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
PHP
ln -s "$theme" "$dir/wp-content/themes/omniatv-theme"
OTV_WP="$dir" OTV_PORT="$port" php "$theme/tools/visual-check/seed.php" install
OTV_WP="$dir" OTV_PORT="$port" php "$theme/tools/visual-check/seed.php"
rm -rf "$tmp"
