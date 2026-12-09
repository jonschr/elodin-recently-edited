<?php
// Creates temporary posts and a subscriber; run only on the dedicated development site.
// wp --skip-plugins=elodin-recently-edited eval-file tests/server-search-smoke.php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit; }
if ( ! defined( 'ELODIN_RECENTLY_EDITED_DIR' ) ) { require dirname( __DIR__ ) . '/elodin-recently-edited.php'; }
function recently_edited_search_check( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
function recently_edited_search_request( $query, $type = 'all' ) {
	$request = new WP_REST_Request( 'GET', '/elodin-recently-edited/v1/search' );
	$request->set_param( 'q', $query );
	$request->set_param( 'post_type', $type );
	return rest_do_request( $request );
}
$original_user = get_current_user_id();
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
recently_edited_search_check( ! empty( $admins ), 'A test administrator is required.' );
wp_set_current_user( $admins[0]->ID );
show_admin_bar( true );
$fixtures = array();
$subscriber = 0;
$token = 'searchsmoke' . str_replace( '-', '', wp_generate_uuid4() );
$limit = function () { return 1; };
$writes = array();
$watch = function ( $name ) use ( &$writes ) {
	if ( preg_match( '/^_transient_(timeout_)?elodin_recently_edited_(menu_|media_v2_)/', $name ) ) { $writes[] = $name; }
};
try {
	foreach ( range( 0, 52 ) as $index ) {
		$id = wp_insert_post( array(
			'post_type' => $index === 52 ? 'page' : 'post',
			'post_title' => $token . ( $index === 0 ? '%_literal older needle' : ' newer filler' ),
			'post_name' => 'lookup-' . $token . '-' . $index,
			'post_status' => 'draft',
			'post_date' => $index === 0 ? '2020-01-01 00:00:00' : current_time( 'mysql' ),
		), true );
		recently_edited_search_check( ! is_wp_error( $id ), 'Could not create search fixture.' );
		$fixtures[] = $id;
	}
	add_filter( 'elodin_recently_edited_menu_item_limit', $limit );
	wp_cache_delete( elodin_recently_edited_get_global_menu_cache_key(), 'elodin_recently_edited' );
	$menu = rest_do_request( new WP_REST_Request( 'GET', '/elodin-recently-edited/v1/menu' ) );
	recently_edited_search_check( ! in_array( $fixtures[0], wp_list_pluck( $menu->get_data()['rows'], 'postId' ), true ), 'Older fixture unexpectedly in initial index.' );
	add_action( 'added_option', $watch );
	add_action( 'updated_option', $watch );
	foreach ( array( 'older needle', 'lookup-' . $token . '-0', (string) $fixtures[0], $token . '%_' ) as $query ) {
		$response = recently_edited_search_request( $query, 'post' );
		recently_edited_search_check( 200 === $response->get_status(), 'Search failed: ' . $query );
		recently_edited_search_check( in_array( $fixtures[0], wp_list_pluck( $response->get_data()['rows'], 'postId' ), true ), 'Older post not found by title, slug, or ID.' );
	}
	$literal = recently_edited_search_request( $token . '%_', 'post' )->get_data();
	recently_edited_search_check( count( $literal['rows'] ) === 1, 'SQL wildcard characters were not treated literally.' );
	$all = recently_edited_search_request( $token )->get_data();
	recently_edited_search_check( count( $all['rows'] ) === 50 && $all['hasMore'], 'Search result bound or overflow indicator failed.' );
	$pages = recently_edited_search_request( $token, 'page' )->get_data();
	recently_edited_search_check( count( $pages['rows'] ) === 1 && 'page' === $pages['rows'][0]['postType'], 'Selected post type was ignored.' );
	recently_edited_search_check( 'no-store, private' === recently_edited_search_request( $token )->get_headers()['Cache-Control'], 'Search response may be cached publicly.' );
	foreach ( array( '', ' ', 'x', str_repeat( 'x', 101 ) ) as $bad_query ) {
		recently_edited_search_check( 400 === recently_edited_search_request( $bad_query )->get_status(), 'Invalid query accepted.' );
	}
	recently_edited_search_check( 400 === recently_edited_search_request( $token, 'attachment' )->get_status(), 'Disallowed type accepted.' );
	recently_edited_search_check( empty( $writes ), 'Search persisted payload options.' );
	wp_set_current_user( 0 );
	recently_edited_search_check( recently_edited_search_request( $token )->get_status() >= 400, 'Guest can search private content.' );
	$subscriber = wp_insert_user( array( 'user_login' => $token, 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
	recently_edited_search_check( ! is_wp_error( $subscriber ), 'Could not create subscriber fixture.' );
	wp_set_current_user( $subscriber );
	$denied = recently_edited_search_request( $token );
	recently_edited_search_check( $denied->get_status() >= 400 || empty( $denied->get_data()['rows'] ), 'Subscriber can see administrator draft rows.' );
} finally {
	remove_action( 'added_option', $watch );
	remove_action( 'updated_option', $watch );
	wp_set_current_user( $admins[0]->ID );
	wp_cache_delete( elodin_recently_edited_get_global_menu_cache_key(), 'elodin_recently_edited' );
	remove_filter( 'elodin_recently_edited_menu_item_limit', $limit );
	foreach ( $fixtures as $id ) { wp_delete_post( $id, true ); }
	if ( $subscriber && ! is_wp_error( $subscriber ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $subscriber );
	}
	wp_set_current_user( $original_user );
}
echo "Server search smoke passed: beyond-index title/slug/ID search, literal wildcards, type scope, bounded results, validation, permissions, and no stored payloads.\n";
