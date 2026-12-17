<?php
// Staging only: replace the content of the designed pages with data/pages/<slug>.html.
// Usage (from the staging folder): wp eval-file ~/nzm-src/tools/apply_pages.php --user=<admin>
if ( strpos( home_url(), 'staging.nizamiye.ng' ) === false ) { echo "Refusing: not staging\n"; return; }
$dir = getenv( 'HOME' ) . '/nzm-src/data/pages/';
$bk  = getenv( 'HOME' ) . '/nzm-backups/';
foreach ( glob( $dir . '*.html' ) as $f ) {
	$slug = basename( $f, '.html' );
	$p = get_page_by_path( $slug );
	if ( ! $p ) { echo "$slug: page not found\n"; continue; }
	file_put_contents( $bk . 'page-' . $slug . '-' . gmdate( 'Ymd-His' ) . '.html', $p->post_content );
	wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( file_get_contents( $f ) ) ) );
	echo "$slug: updated (page $p->ID)\n";
}
$md = get_page_by_path( 'from-the-medical-director' );
foreach ( array( 'from-the-medical-director' => 'A message to our patients and their families.', 'mission-vision' => 'What drives us, and where we are going.', 'our-quality-policy' => 'The principles behind every part of our care.', 'community-health' => 'Medical outreach for underserved communities in Nigeria.' ) as $s => $t ) { $x = get_page_by_path( $s ); if ( $x && ! get_post_meta( $x->ID, 'nzm_tagline', true ) ) { update_post_meta( $x->ID, 'nzm_tagline', $t ); } }
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
