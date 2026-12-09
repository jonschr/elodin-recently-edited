<?php
// Run with wp --skip-plugins=elodin-recently-edited eval-file tests/cache-storage-smoke.php.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit; }
if ( ! defined( 'ELODIN_RECENTLY_EDITED_DIR' ) ) { require dirname( __DIR__ ) . '/elodin-recently-edited.php'; }

function recently_edited_cache_check( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}

recently_edited_cache_check( realpath( ELODIN_RECENTLY_EDITED_DIR ) === dirname( __DIR__ ), 'Wrong plugin checkout loaded; use --skip-plugins=elodin-recently-edited.' );
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
recently_edited_cache_check( ! empty( $admins ), 'A test administrator is required.' );
$original_user = get_current_user_id();
$original_storage = get_option( 'elodin_recently_edited_cache_storage_version', null );
$original_dirty = get_option( 'elodin_recently_edited_menu_cache_dirty', null );
$original_generation = get_option( 'elodin_recently_edited_menu_cache_version', null );
$external_cache = wp_using_ext_object_cache();
$fixture = 'cache_smoke_' . wp_generate_uuid4();
$names = array();
$unrelated = '_transient_' . $fixture;
$payload = array( 'rows' => array( str_repeat( 'cache payload ', 10000 ) ) );
try {
	wp_set_current_user( $admins[0]->ID );
	show_admin_bar( true );
	delete_option( 'elodin_recently_edited_cache_storage_version' );
	// Include old generations, both payload types, timeouts, and orphaned rows.
	foreach ( range( 1, 110 ) as $index ) {
		$prefix = $index % 2 ? '_transient_' : '_transient_timeout_';
		$type = $index % 3 ? 'menu_' : 'media_v2_';
		$name = $prefix . 'elodin_recently_edited_' . $type . $fixture . '_' . $index;
		$names[] = $name;
		add_option( $name, $index % 2 ? 'old rendered payload' : time() - 100, '', false );
	}
	add_option( $unrelated, 'keep', '', false );
	wp_set_current_user( 0 );
	elodin_recently_edited_cleanup_legacy_cache();
	recently_edited_cache_check( false !== get_option( $names[0], false ), 'Guest ran migration.' );
	wp_set_current_user( $admins[0]->ID );
	// Simulate a site that enabled external caching after writing DB transients.
	wp_using_ext_object_cache( true );
	elodin_recently_edited_cleanup_legacy_cache();
	$remaining = array_filter( $names, function ( $name ) { return false !== get_option( $name, false ); } );
	recently_edited_cache_check( count( $remaining ) >= 100, 'Cleanup exceeded its batch limit.' );
	recently_edited_cache_check( ! get_option( 'elodin_recently_edited_cache_storage_version', 0 ), 'Migration retired before finishing.' );
	for ( $pass = 0; $pass < 20 && ! get_option( 'elodin_recently_edited_cache_storage_version', 0 ); $pass++ ) {
		elodin_recently_edited_cleanup_legacy_cache();
	}
	foreach ( $names as $name ) {
		recently_edited_cache_check( false === get_option( $name, false ), 'Legacy option remains: ' . $name );
	}
	recently_edited_cache_check( 1 === (int) get_option( 'elodin_recently_edited_cache_storage_version' ), 'Migration did not finish.' );
	recently_edited_cache_check( 'keep' === get_option( $unrelated ), 'Cleanup removed an unrelated option.' );

	// Without Redis/Memcached, payloads must never fall back to options.
	wp_using_ext_object_cache( false );
	$key = elodin_recently_edited_get_global_menu_cache_key();
	elodin_recently_edited_set_global_menu_cache_item( $payload );
	recently_edited_cache_check( $payload === elodin_recently_edited_get_global_menu_cache_item(), 'Object cache did not retain payload.' );
	recently_edited_cache_check( false === get_option( '_transient_' . $key, false ), 'Menu payload was written to options.' );
	elodin_recently_edited_clear_menu_cache();
	recently_edited_cache_check( false === wp_cache_get( $key, 'elodin_recently_edited' ), 'Refresh did not delete old object cache.' );
	recently_edited_cache_check( false === elodin_recently_edited_get_global_menu_cache_item(), 'Refresh reused old generation.' );
	$writes = array();
	$track_write = function ( $name ) use ( &$writes ) {
		if ( preg_match( '/^_transient_(timeout_)?elodin_recently_edited_(menu_|media_v2_)/', $name ) ) { $writes[] = $name; }
	};
	add_action( 'added_option', $track_write );
	add_action( 'updated_option', $track_write );
	try {
		$menu = rest_do_request( new WP_REST_Request( 'GET', '/elodin-recently-edited/v1/menu' ) );
		recently_edited_cache_check( 200 === $menu->get_status() && ! empty( $menu->get_data()['nodes']['root'] ), 'Menu did not rebuild.' );
		$media = rest_do_request( new WP_REST_Request( 'GET', '/elodin-recently-edited/v1/media' ) );
		recently_edited_cache_check( 200 === $media->get_status() && isset( $media->get_data()['items'] ), 'Media endpoint failed.' );
		recently_edited_cache_check( empty( $writes ), 'REST wrote database cache options.' );
		$media_key = 'elodin_recently_edited_media_v2_' . get_current_user_id() . '_' . elodin_recently_edited_get_client_menu_cache_version();
		recently_edited_cache_check( $media->get_data() === wp_cache_get( $media_key, 'elodin_recently_edited' ), 'Media object cache is missing.' );
	} finally {
		remove_action( 'added_option', $track_write );
		remove_action( 'updated_option', $track_write );
	}
} finally {
	foreach ( array_merge( $names, array( $unrelated ) ) as $name ) { delete_option( $name ); }
	foreach ( array( 'cache_storage_version' => $original_storage, 'menu_cache_version' => $original_generation, 'menu_cache_dirty' => $original_dirty ) as $suffix => $value ) {
		$name = 'elodin_recently_edited_' . $suffix;
		if ( null === $value ) { delete_option( $name ); }
		else { update_option( $name, $value, false ); }
	}
	wp_using_ext_object_cache( $external_cache );
	wp_set_current_user( $original_user );
}
echo "Cache storage smoke passed: bounded legacy cleanup, object-cache reads, invalidation, and no menu/media transient writes.\n";
