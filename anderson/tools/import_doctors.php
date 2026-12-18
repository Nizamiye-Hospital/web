<?php
// Creates or updates Anderson's doctor profiles from anderson/doctors/doctors.json. Staging only.
// Only name, title, department and photo are used.
if ( home_url() !== 'https://staging.andersonshospital.com' ) { exit( "not staging\n" ); }
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$dir  = dirname( __DIR__ ) . '/doctors';
$docs = json_decode( file_get_contents( "$dir/doctors.json" ), true );
foreach ( $docs as $i => $d ) {
	$existing = get_page_by_path( $d['slug'], OBJECT, 'doctor' );
	$intro    = sprintf( '%s is a %s at Anderson’s Hospital, Port Harcourt.', $d['name'], strtolower( $d['job'] ) === 'medical director' ? 'the Medical Director' : $d['job'] );
	if ( 'Medical Director' === $d['job'] ) { $intro = $d['name'] . ' is the Medical Director of Anderson’s Hospital, Port Harcourt. <a href="/from-the-medical-director/">Read his message to patients</a>.'; }
	$post = array( 'post_type' => 'doctor', 'post_status' => 'publish', 'post_title' => $d['name'], 'post_name' => $d['slug'], 'menu_order' => $i, 'post_content' => "<!-- wp:paragraph -->\n<p>$intro</p>\n<!-- /wp:paragraph -->" );
	if ( $existing ) { $post['ID'] = $existing->ID; $id = wp_update_post( $post ); } else { $id = wp_insert_post( $post ); }
	update_post_meta( $id, 'nzm_job', $d['job'] );
	$tids = array();
	foreach ( $d['terms'] as $k => $slug ) {
		$t = term_exists( $slug, 'doctor_department' );
		if ( ! $t ) { $t = wp_insert_term( $d['term_names'][ $k ], 'doctor_department', array( 'slug' => $slug ) ); }
		$tids[] = (int) $t['term_id'];
	}
	wp_set_object_terms( $id, $tids, 'doctor_department' );
	if ( ! empty( $d['photo'] ) && ! has_post_thumbnail( $id ) ) {
		$tmp = wp_tempnam( $d['photo'] ); copy( "$dir/{$d['photo']}", $tmp );
		$att = media_handle_sideload( array( 'name' => $d['photo'], 'tmp_name' => $tmp ), $id, $d['name'] );
		if ( ! is_wp_error( $att ) ) { update_post_meta( $att, '_wp_attachment_image_alt', $d['name'] ); set_post_thumbnail( $id, $att ); }
	}
	if ( ! empty( $d['photo_url'] ) ) { update_post_meta( $id, 'nzm_photo', $d['photo_url'] ); }
	nzm_refresh_doctor_summary( $id );
	echo "$id {$d['name']}\n";
}
$p = get_page_by_path( 'doctors' );
if ( $p ) { update_post_meta( $p->ID, '_wp_page_template', 'doctors' ); update_post_meta( $p->ID, 'nzm_tagline', 'Meet the specialists caring for you at Anderson’s Hospital.' ); echo "doctors page {$p->ID}\n"; }
