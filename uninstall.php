<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
foreach ( array( 'crawler_report_key', 'crawler_report_connected', 'crawler_report_badge', 'crawler_report_pending' ) as $opt ) {
	delete_option( $opt );
}
