<?php
// Removes settings only. The consent log table is deliberately kept as proof of consent;
// drop {prefix}lcc_consent_log manually if you really want it gone.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'lcc_options' );
delete_option( 'lcc_db_version' );
wp_clear_scheduled_hook( 'lcc_purge_log' );
