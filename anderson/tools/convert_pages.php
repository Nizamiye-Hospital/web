<?php
// Anderson's staging only: convert Enfold pages to blocks for the new theme. Originals kept in post meta _nzm_enfold_backup and in Revisions.
if ( strpos( home_url(), 'staging.andersonshospital.com' ) === false ) { echo "Refusing: not Anderson's staging\n"; return; }
$base = getenv( 'HOME' ) . '/nzm-src';
require_once $base . '/tools/conv.php';
$depts = include $base . '/anderson/theme/andersons/inc/departments.php';
$map = array();
foreach ( $depts as $g => $items ) { foreach ( $items as $d ) { $map[ trim( $d[2], '/' ) ] = $d; } }
$front = (int) get_option( 'page_on_front' );
$offset = (int) ( $args[0] ?? 0 ); $limit = (int) ( $args[1] ?? 15 );
$pages = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => $limit, 'offset' => $offset, 'orderby' => 'ID', 'order' => 'ASC' ) );
$n = 0; $doctors = get_option( 'and_enfold_doctors', array() );
foreach ( $pages as $p ) {
	if ( $p->ID === $front ) { continue; } // homepage is rebuilt separately
	$b = get_post_meta( $p->ID, '_nzm_enfold_backup', true );
	if ( '' === $b ) {
		$src = $p->post_content;
		$clean = get_post_meta( $p->ID, '_aviaLayoutBuilderCleanData', true );
		if ( is_string( $clean ) && false !== strpos( $clean, '[av_' ) && false === strpos( $src, '[av_' ) ) { $src = $clean; }
		add_post_meta( $p->ID, '_nzm_enfold_backup', wp_slash( $src ), true );
	} else { $src = $b; }
	$path = trim( wp_parse_url( get_permalink( $p ), PHP_URL_PATH ), '/' );
	$c = new NZM_Enfold_Converter();
	$c->is_department = isset( $map[ $path ] );
	$new = false !== strpos( $src, '[av_' ) ? $c->convert( $src ) : $src;
	if ( $new !== $p->post_content ) { wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( $new ) ) ); $n++; }
	update_post_meta( $p->ID, '_aviaLayoutBuilder_active', '' );
	if ( $c->is_department ) {
		update_post_meta( $p->ID, '_wp_page_template', 'department' );
		$d = $map[ $path ];
		if ( ! get_post_meta( $p->ID, 'nzm_tagline', true ) ) { update_post_meta( $p->ID, 'nzm_tagline', $d[4] ); }
		if ( $d[3] && ! has_post_thumbnail( $p->ID ) ) { $att = attachment_url_to_postid( home_url( $d[3] ) ); if ( $att ) { set_post_thumbnail( $p->ID, $att ); } }
	}
	foreach ( $c->doctors as $doc ) { $doc['page'] = $p->post_name; $doctors[] = $doc; }
	echo $p->ID, ' ', $p->post_name, $c->is_department ? ' [department]' : '', "\n";
}
update_option( 'and_enfold_doctors', $doctors, false );
echo "converted $n of " . count( $pages ) . "\n";
