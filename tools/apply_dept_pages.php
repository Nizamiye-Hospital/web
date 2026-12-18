<?php
// Applies data/pages/<slug>.html to the given department pages (args: slugs). Backs up each page's current
// content to ~/nzm-backups/page-<slug>-<timestamp>.html first. Staging only.
if ( strpos( home_url(), 'staging.nizamiye.ng' ) === false ) { exit( "not staging\n" ); }
$src = getenv( 'HOME' ) . '/nzm-src/data/pages';
$bak = getenv( 'HOME' ) . '/nzm-backups';
if ( ! is_dir( $bak ) ) { mkdir( $bak, 0700 ); }
$ts = gmdate( 'Ymd-His' );
foreach ( $args as $slug ) {
	$p = get_page_by_path( $slug );
	$f = "$src/" . str_replace( '/', '__', $slug ) . ".html";
	if ( ! $p || ! is_file( $f ) ) { echo "skip $slug\n"; continue; }
	file_put_contents( "$bak/page-" . str_replace( '/', '__', $slug ) . "-$ts.html", $p->post_content );
	$r = wp_update_post( array( 'ID' => $p->ID, 'post_content' => file_get_contents( $f ) ), true );
	echo ( is_wp_error( $r ) ? 'FAIL ' : 'ok   ' ) . "$slug\n";
}
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
