<?php
// Creates and removes three published fixtures; run on the dedicated development site.
// Run with wp --skip-plugins=elodin-recently-edited eval-file tests/count-overflow-smoke.php.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit; }
if ( ! defined( 'ELODIN_RECENTLY_EDITED_DIR' ) ) { require dirname( __DIR__ ) . '/elodin-recently-edited.php'; }
function recently_edited_overflow_check( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
$original_user = get_current_user_id();
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
recently_edited_overflow_check( ! empty( $admins ), 'A test administrator is required.' );
wp_set_current_user( $admins[0]->ID );
show_admin_bar( true );
$fixtures = array();
try {
	foreach ( range( 1, 3 ) as $index ) {
		$id = wp_insert_post( array( 'post_type' => 'post', 'post_title' => 'Overflow smoke fixture ' . $index, 'post_status' => 'publish' ), true );
		recently_edited_overflow_check( ! is_wp_error( $id ), 'Could not create overflow fixture.' );
		$fixtures[] = $id;
	}
	$posts = array();
	foreach ( elodin_recently_edited_get_switchable_post_types() as $type => $object ) {
		$posts = get_posts( array( 'post_type' => $type, 'posts_per_page' => 3, 'post_status' => 'publish' ) );
		if ( count( $posts ) === 3 && elodin_recently_edited_count_group_rows( array(), $posts ) === 3 ) { break; }
	}
	recently_edited_overflow_check( count( $posts ) === 3, 'The test site needs three editable published posts of an enabled type.' );
	$limit = function () { return 2; };
	$fixture_count = 2;
	$query = function ( $args ) use ( $posts, $type, &$fixture_count ) {
		$args['post__in'] = isset( $args['post_type'] ) && $args['post_type'] === $type
			? wp_list_pluck( array_slice( $posts, 0, $fixture_count ), 'ID' ) : array( -1 );
		return $args;
	};
	add_filter( 'elodin_recently_edited_menu_item_limit', $limit );
	add_filter( 'elodin_recently_edited_menu_query_args', $query );
	try {
		recently_edited_overflow_check( 2 === elodin_recently_edited_count_group_rows( array( $posts[0] ), array_slice( $posts, 0, 2 ) ), 'Exact limit or duplicate count failed.' );
		recently_edited_overflow_check( 3 === elodin_recently_edited_count_group_rows( array(), $posts ), 'Overflow probe failed.' );
		foreach ( array( 1, 2, 3 ) as $fixture_count ) {
			wp_cache_delete( elodin_recently_edited_get_global_menu_cache_key(), 'elodin_recently_edited' );
			$response = rest_do_request( new WP_REST_Request( 'GET', '/elodin-recently-edited/v1/menu' ) );
			recently_edited_overflow_check( 200 === $response->get_status(), 'Menu endpoint failed.' );
			$html = $response->get_data()['nodes']['types']['title'];
			$expected = $fixture_count > 2 ? '2+' : (string) $fixture_count;
			preg_match( '/data-related-target="' . preg_quote( $type, '/' ) . '"[^>]*>.*?<span class="elodin-related-pill-count">([^<]+)<\/span>/s', $html, $matches );
			recently_edited_overflow_check( isset( $matches[1] ) && $matches[1] === $expected, 'Wrong pill count for fixture size ' . $fixture_count );
			$rows = array_filter( $response->get_data()['rows'], function ( $row ) use ( $type ) { return $row['postType'] === $type; } );
			recently_edited_overflow_check( count( $rows ) <= 2, 'Overflow probe leaked an extra row into the menu.' );
		}
	} finally {
		wp_cache_delete( elodin_recently_edited_get_global_menu_cache_key(), 'elodin_recently_edited' );
		remove_filter( 'elodin_recently_edited_menu_item_limit', $limit );
		remove_filter( 'elodin_recently_edited_menu_query_args', $query );
		wp_set_current_user( $original_user );
	}
} finally {
	foreach ( $fixtures as $id ) { wp_delete_post( $id, true ); }
	wp_set_current_user( $original_user );
}
echo "Count overflow smoke passed: below limit, exact limit, overflow, duplicates, rendered badges, and row cap.\n";
