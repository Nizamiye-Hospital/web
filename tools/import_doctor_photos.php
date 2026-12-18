<?php
// Sets each doctor's featured image to the new studio portrait. Staging only.
// Photos are NOT kept in the Git repository (it is public). Upload nzm-doctor-photos.zip to the hosting
// account's home folder, unzip it into ~/nzm-doctor-photos/, then run this with WP-CLI.
// The previous featured image stays in the Media Library; its ID is kept in _nzm_prev_thumbnail.
if ( strpos( home_url(), 'staging.nizamiye.ng' ) === false ) { exit( "not staging\n" ); }
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$dir  = getenv( 'HOME' ) . '/nzm-doctor-photos';
$list = json_decode( file_get_contents( "$dir/doctor-photos.json" ), true );
$skip = array_map( 'intval', array_filter( explode( ',', (string) getenv( 'NZM_SKIP' ) ) ) );
foreach ( $list as $d ) {
	if ( in_array( (int) $d['id'], $skip, true ) ) { echo "held {$d['id']}\n"; continue; }
	$p = get_post( $d['id'] );
	if ( ! $p || 'doctor' !== $p->post_type || $p->post_name !== $d['slug'] ) { echo "skip {$d['id']} (not found / slug mismatch)\n"; continue; }
	$cur = get_post_thumbnail_id( $p->ID );
	if ( $cur && basename( get_attached_file( $cur ) ) === $d['file'] ) { echo "ok   {$p->post_title} (already set)\n"; continue; }
	$tmp = wp_tempnam( $d['file'] ); copy( "$dir/{$d['file']}", $tmp );
	$att = media_handle_sideload( array( 'name' => $d['file'], 'tmp_name' => $tmp ), $p->ID, $p->post_title );
	if ( is_wp_error( $att ) ) { echo "FAIL {$p->post_title}: " . $att->get_error_message() . "\n"; continue; }
	update_post_meta( $att, '_wp_attachment_image_alt', $p->post_title );
	if ( $cur ) { update_post_meta( $p->ID, '_nzm_prev_thumbnail', $cur ); }
	set_post_thumbnail( $p->ID, $att );
	echo "set  {$p->post_title}\n";
}
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
echo "finished\n";
