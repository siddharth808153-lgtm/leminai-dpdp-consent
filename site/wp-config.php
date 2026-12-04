<?php
/**
 * WordPress local configuration for LeminAi (SQLite + PHP 8.5 local server).
 */

define( 'DB_NAME', 'leminai_local' );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// SQLite database location inside wp-content/database/
define( 'DB_DIR', __DIR__ . '/wp-content/database/' );
define( 'DB_FILE', '.ht.sqlite' );

define( 'AUTH_KEY',         'lmn-local-auth-84f2a9c1e7b03d52a19c8e4b6d7f2a10' );
define( 'SECURE_AUTH_KEY',  'lmn-local-sec-91e3b8d2c6a04e71b28d9f5c7e8a3b21' );
define( 'LOGGED_IN_KEY',    'lmn-local-log-73c4d9e1a5b08f62c39e0a6d8f9b4c32' );
define( 'NONCE_KEY',        'lmn-local-non-65b5e0f2d4c19a73d40f1b7e9a0c5d43' );
define( 'AUTH_SALT',        'lmn-local-aslt-57a6f1e3c2d20b84e51a2c8f0b1d6e54' );
define( 'SECURE_AUTH_SALT', 'lmn-local-sslt-49f7e2d4b1e31c95f62b3d9a1c2e7f65' );
define( 'LOGGED_IN_SALT',   'lmn-local-lslt-31e8d3c5a0f42d06a73c4e0b2d3f8a76' );
define( 'NONCE_SALT',       'lmn-local-nslt-23d9c4b6f9a53e17b84d5f1c3e4a9b87' );

$table_prefix = 'wp_';

define( 'WP_HOME', 'http://127.0.0.1:8085' );
define( 'WP_SITEURL', 'http://127.0.0.1:8085' );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
