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
foreach ( array( 'from-the-medical-director' => 'A message to our patients and their families.', 'mission-vision' => 'What drives us, and where we are going.', 'our-quality-policy' => 'The principles behind every part of our care.', 'community-health' => 'Medical outreach for underserved communities in Nigeria.', 'rooms-and-suits' => 'Comfortable rooms and specialised care units.', 'accommodation' => 'Help finding a comfortable place to stay.', 'visiting-hours' => 'When you can visit patients on the wards and in ICU.', 'patients-right' => 'Your rights and responsibilities as our patient.', 'patient-liaisons-hostess' => 'Friendly help from arrival to departure.', 'vaccination' => 'Travel vaccinations and international certificates.', 'feedback' => 'Tell us how we are doing.' ) as $s => $t ) { $x = get_page_by_path( $s ); if ( $x && ! get_post_meta( $x->ID, 'nzm_tagline', true ) ) { update_post_meta( $x->ID, 'nzm_tagline', $t ); } }
// Full-width layout for pages that hold wide tables or grids.
$ck = get_page_by_path( 'checkup' ); if ( $ck ) { update_post_meta( $ck->ID, '_wp_page_template', 'default' ); }
$rt = get_page_by_path( 'rooms-and-suits' ); if ( $rt && get_the_title( $rt ) === 'Rooms and Suits' ) { wp_update_post( array( 'ID' => $rt->ID, 'post_title' => 'Rooms & Suites' ) ); }
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
