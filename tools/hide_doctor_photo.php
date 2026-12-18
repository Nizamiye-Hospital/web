<?php
// Removes the photo from the given doctor posts (args: post IDs), so the neutral silhouette shows.
// The previous featured image and nzm_photo URL are kept in _nzm_prev_thumbnail / _nzm_prev_photo. Staging only.
if ( strpos( home_url(), 'staging.nizamiye.ng' ) === false ) { exit( "not staging\n" ); }
foreach ( $args as $id ) {
	$p = get_post( (int) $id );
	if ( ! $p || 'doctor' !== $p->post_type ) { echo "skip $id\n"; continue; }
	$t = get_post_thumbnail_id( $p->ID );
	if ( $t ) { update_post_meta( $p->ID, '_nzm_prev_thumbnail', $t ); delete_post_thumbnail( $p->ID ); }
	$u = get_post_meta( $p->ID, 'nzm_photo', true );
	if ( $u ) { update_post_meta( $p->ID, '_nzm_prev_photo', $u ); delete_post_meta( $p->ID, 'nzm_photo' ); }
	echo "hidden $id ({$p->post_name})\n";
}
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
