<?php
// Renames the gastroenterology professor's profile to the agreed public name and gives it a new web address,
// and restores Dr. Ahmedov's earlier (approved) picture. Staging only.
if ( strpos( home_url(), 'staging.nizamiye.ng' ) === false ) { exit( "not staging\n" ); }
$p = get_post( 7931 );
if ( $p && 'doctor' === $p->post_type ) {
	$old = $p->post_title;
	$c = preg_replace( '/Ahmet\s+Danal\S*/iu', 'Ahmed Danali', $p->post_content );
	$c = preg_replace( '/Danal(i|ı)o(g|ğ)lu/iu', 'Danali', $c );
	wp_update_post( array( 'ID' => 7931, 'post_title' => 'Prof. Dr. Ahmed Danali', 'post_name' => 'prof-dr-ahmed-danali', 'post_content' => $c ) );
	delete_post_meta( 7931, '_wp_old_slug' );
	global $wpdb;
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE post_parent = %d AND post_type = 'revision'", 7931 ) );
	echo 'renamed 7931 -> ' . get_permalink( 7931 ) . "\n";
}
$t = (int) get_post_meta( 7818, '_nzm_prev_thumbnail', true );
if ( $t ) { set_post_thumbnail( 7818, $t ); }
$u = get_post_meta( 7818, '_nzm_prev_photo', true );
if ( $u ) { update_post_meta( 7818, 'nzm_photo', $u ); }
echo "restored 7818 photo ($t)\n";
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
