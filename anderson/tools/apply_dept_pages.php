<?php
// Applies anderson/pages/dept__<slug>.html to Anderson's department pages (args: slugs) with the department template.
// Keeps the previous content in post meta and in ~/nzm-backups. Staging only.
if ( strpos( home_url(), 'staging.andersonshospital.com' ) === false ) { exit( "not Anderson's staging\n" ); }
$src = getenv( 'HOME' ) . '/nzm-src/anderson/pages';
$bak = getenv( 'HOME' ) . '/nzm-backups'; if ( ! is_dir( $bak ) ) { mkdir( $bak, 0700 ); }
$ts  = gmdate( 'Ymd-His' );
$titles = array( 'ent' => 'ENT (Ear, Nose & Throat)', 'urology' => 'Urology', 'general-surgery' => 'General Surgery' );
foreach ( $args as $slug ) {
	$k = str_replace( '/', '__', $slug );
	$p = get_page_by_path( $slug );
	$f = "$src/dept__$k.html";
	if ( ! $p || ! is_file( $f ) ) { echo "skip $slug\n"; continue; }
	file_put_contents( "$bak/anderson-page-$k-$ts.html", $p->post_content );
	add_post_meta( $p->ID, '_nzm_prev_content_' . $ts, wp_slash( $p->post_content ) );
	$u = array( 'ID' => $p->ID, 'post_content' => wp_slash( file_get_contents( $f ) ), 'page_template' => 'department' );
	if ( isset( $titles[ $slug ] ) ) { $u['post_title'] = $titles[ $slug ]; }
	$r = wp_update_post( $u, true );
	echo ( is_wp_error( $r ) ? 'FAIL ' : 'ok   ' ) . "$slug\n";
}
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
