<?php
// Nizamiye Beauty Clinic – staging.beauty.nizamiye.ng only. Creates or updates every page, the menu,
// the front page, featured images and the site icon. Re-runnable: existing pages are updated, never deleted.
// Usage (from the staging folder): wp eval-file ~/nzm-src/beauty/tools/apply.php --user=1
if ( home_url() !== 'https://staging.beauty.nizamiye.ng' ) { exit( "not beauty staging\n" ); }
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
$base  = getenv( 'HOME' ) . '/nzm-src/beauty';
$pages = "$base/pages";
$depts = include "$base/theme/beauty/inc/departments.php";
$up    = wp_upload_dir( '2026/12' )['path'];

// Attachment for a file already in uploads/2026/12 (created once, then reused).
function nb_attachment( $name, $title ) {
	$up = wp_upload_dir( '2026/12' )['path'];
	$ex = get_posts( array( 'post_type' => 'attachment', 'name' => sanitize_title( $name ), 'numberposts' => 1, 'post_status' => 'inherit' ) );
	if ( $ex ) { return $ex[0]->ID; }
	$file = "$up/$name-1600.webp";
	if ( ! is_file( $file ) ) { echo "missing $file\n"; return 0; }
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $title, 'post_name' => sanitize_title( $name ), 'post_status' => 'inherit' ), $file );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}
function nb_page( $slug, $title, $file, $template, $parent = 0, $tagline = '' ) {
	$path = $parent ? get_post( $parent )->post_name . '/' . $slug : $slug;
	$p    = get_page_by_path( $path );
	$arr  = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_parent' => $parent,
		'post_content' => wp_slash( file_get_contents( $file ) ), 'page_template' => $template );
	if ( $p ) {
		add_post_meta( $p->ID, '_nzm_prev_content_' . gmdate( 'Ymd_His' ), wp_slash( $p->post_content ) );
		$arr['ID'] = $p->ID; $id = wp_update_post( $arr );
	} else { $id = wp_insert_post( $arr ); }
	if ( $tagline ) { update_post_meta( $id, 'nzm_tagline', $tagline ); }
	return $id;
}

// 1. Ordinary pages
$ids = array();
foreach ( array(
	'home'       => array( 'Home', 'front-page', '' ),
	'treatments' => array( 'Treatments', 'designed', 'Face, skin and body treatments in Asokoro, Abuja' ),
	'about'      => array( 'About us', 'designed', 'The aesthetic clinic of Nizamiye Hospital' ),
	'your-visit' => array( 'Before & after your treatment', 'designed', 'How to prepare, and how to look after your skin afterwards' ),
	'faq'        => array( 'FAQ', 'designed', 'Answers about booking, treatments and prices' ),
	'contact'    => array( 'Contact', 'designed', 'WhatsApp, call or visit us in Asokoro' ),
) as $slug => $d ) {
	$ids[ $slug ] = nb_page( $slug, $d[0], "$pages/$slug.html", 'home' === $slug ? '' : $d[1], 0, $d[2] );
}
echo 'pages ' . count( $ids ) . "\n";

// 2. Treatment pages (children of Treatments) with their header photo
$tr = json_decode( file_get_contents( "$pages/treatments.json" ), true );
if ( ! $tr ) { exit( "could not read treatments.py\n" ); }
$n = 0;
foreach ( $tr as $slug => $t ) {
	$id  = nb_page( $slug, $t[0], "$pages/tr__$slug.html", 'department', $ids['treatments'], $t[1] );
	$att = nb_attachment( $t[2], $t[0] . ' at Nizamiye Beauty Clinic' );
	if ( $att ) { set_post_thumbnail( $id, $att ); }
	$n++;
}
echo "treatments $n\n";

// 3. Front page, sample content to trash (not deleted), names
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );
foreach ( array( 'sample-page' => 'page', 'hello-world' => 'post' ) as $s => $type ) {
	$p = get_page_by_path( $s, OBJECT, $type );
	if ( $p && 'trash' !== $p->post_status ) { wp_trash_post( $p->ID ); echo "trashed $s\n"; }
}
update_option( 'blogname', 'Nizamiye Beauty Clinic' );
update_option( 'blogdescription', 'Face, skin and body treatments in Asokoro, Abuja' );
update_option( 'blog_public', 0 );

// 4. Menu: Treatments [All treatments, groups with their treatments], About, Before & after, FAQ, Contact
$l   = function ( $label, $url ) { return '<!-- wp:navigation-link {"label":' . wp_json_encode( $label ) . ',"url":"' . $url . '","kind":"custom"} /-->'; };
$sub = function ( $label, $url, $inner ) { return '<!-- wp:navigation-submenu {"label":' . wp_json_encode( $label ) . ',"url":"' . $url . '","kind":"custom"} -->' . $inner . '<!-- /wp:navigation-submenu -->'; };
$tm  = $l( 'All treatments', '/treatments/' );
foreach ( $depts as $g => $items ) {
	if ( 1 === count( $items ) ) { $tm .= $l( $items[0][1], $items[0][2] ); continue; }
	$in = ''; foreach ( $items as $d ) { $in .= $l( $d[1], $d[2] ); }
	$tm .= $sub( $g, '/treatments/?group=' . sanitize_title( $g ), $in );
}
$nav = $sub( 'Treatments', '/treatments/', $tm ) . $l( 'About', '/about/' ) . $l( 'Before & after', '/your-visit/' ) . $l( 'FAQ', '/faq/' ) . $l( 'Contact', '/contact/' );
$ex  = get_posts( array( 'post_type' => 'wp_navigation', 'name' => 'nb-primary', 'post_status' => 'any', 'numberposts' => 1 ) );
$arr = array( 'post_type' => 'wp_navigation', 'post_title' => 'Main menu', 'post_name' => 'nb-primary', 'post_status' => 'publish', 'post_content' => wp_slash( $nav ) );
if ( $ex ) { $arr['ID'] = $ex[0]->ID; $nav_id = wp_update_post( $arr ); } else { $nav_id = wp_insert_post( $arr ); }
$hf = get_theme_root() . '/beauty/parts/header.html';
file_put_contents( $hf, preg_replace( '/"ref":(\{\{NAV_ID\}\}|\d+)/', '"ref":' . (int) $nav_id, file_get_contents( $hf ) ) );
echo "menu $nav_id\n";

// 5. Site icon from the brand favicon (WordPress's own icon sizes)
if ( ! get_option( 'site_icon' ) && is_file( "$up/nb-favicon.png" ) ) {
	$si = new WP_Site_Icon();
	add_filter( 'intermediate_image_sizes_advanced', array( $si, 'additional_sizes' ) );
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Nizamiye Beauty site icon', 'post_status' => 'inherit' ), "$up/nb-favicon.png" );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, "$up/nb-favicon.png" ) );
	update_post_meta( $id, '_wp_attachment_context', 'site-icon' );
	update_option( 'site_icon', $id );
	echo "site icon $id\n";
}
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
wp_cache_flush();
echo "done\n";
