<?php
// Anderson's staging only: menu, homepage, contact page. Run after the theme files and photos are in place.
if ( strpos( home_url(), 'staging.andersonshospital.com' ) === false ) { echo "Refusing: not Anderson's staging\n"; return; }
$base  = getenv( 'HOME' ) . '/nzm-src/anderson';
$bk    = getenv( 'HOME' ) . '/nzm-backups/';
$depts = include $base . '/theme/andersons/inc/departments.php';
$l = function ( $label, $url ) { return '<!-- wp:navigation-link {"label":' . wp_json_encode( $label ) . ',"url":"' . $url . '","kind":"custom"} /-->'; };
$sub = function ( $label, $url, $inner ) { return '<!-- wp:navigation-submenu {"label":' . wp_json_encode( $label ) . ',"url":"' . $url . '","kind":"custom"} -->' . $inner . '<!-- /wp:navigation-submenu -->'; };
$page_exists = function ( $url ) { return (bool) get_page_by_path( trim( $url, '/' ) ); };
$about = '';
foreach ( array( 'Mission & Vision' => '/mission-vision/', 'Quality Policy' => '/our-quality-policy/', 'From the Medical Director' => '/from-the-medical-director/', 'Insurance' => '/insurance/' ) as $k => $u ) { if ( $page_exists( $u ) ) { $about .= $l( $k, $u ); } }
$dm = $l( 'All Departments', '/all-departments/' );
foreach ( $depts as $g => $items ) { $in = ''; foreach ( $items as $d ) { if ( $page_exists( $d[2] ) ) { $in .= $l( $d[1], $d[2] ); } } if ( $in ) { $dm .= $sub( $g, '/all-departments/?group=' . sanitize_title( $g ), $in ); } }
$pv = '';
foreach ( array( 'Check-up Packages' => '/checkup/', 'Rooms & Suites' => '/rooms-and-suits/', 'Visiting Hours' => '/visiting-hours/', 'Patient Rights' => '/patients-right/', 'FAQ' => '/faq/', 'Feedback' => '/feedback/' ) as $k => $u ) { if ( $page_exists( $u ) ) { $pv .= $l( $k, $u ); } }
$nav = $sub( 'About', '/mission-vision/', $about ) . $sub( 'Departments', '/all-departments/', $dm ) . $l( 'Doctors', '/doctors/' ) . $sub( 'Patients & Visitors', '/checkup/', $pv ) . $l( 'Contact', '/contact/' );
$ex = get_posts( array( 'post_type' => 'wp_navigation', 'name' => 'and-primary', 'post_status' => 'any', 'numberposts' => 1 ) );
$arr = array( 'post_type' => 'wp_navigation', 'post_title' => 'Main menu', 'post_name' => 'and-primary', 'post_status' => 'publish', 'post_content' => wp_slash( $nav ) );
if ( $ex ) { $arr['ID'] = $ex[0]->ID; $nav_id = wp_update_post( $arr ); } else { $nav_id = wp_insert_post( $arr ); }
$hf = get_theme_root() . '/andersons/parts/header.html';
file_put_contents( $hf, preg_replace( '/"ref":(\{\{NAV_ID\}\}|\d+)/', '"ref":' . (int) $nav_id, file_get_contents( $hf ) ) );
echo "menu $nav_id\n";
// homepage
$front = (int) get_option( 'page_on_front' );
if ( $front ) {
	$p = get_post( $front );
	if ( ! get_post_meta( $front, '_nzm_enfold_backup', true ) ) { add_post_meta( $front, '_nzm_enfold_backup', wp_slash( $p->post_content ), true ); }
	file_put_contents( $bk . 'anderson-home-' . gmdate( 'Ymd-His' ) . '.html', $p->post_content );
	wp_update_post( array( 'ID' => $front, 'post_content' => wp_slash( file_get_contents( $base . '/pages/home.html' ) ) ) );
	update_post_meta( $front, '_aviaLayoutBuilder_active', '' );
	echo "home $front\n";
}
// contact page (new)
$c = get_page_by_path( 'contact' );
$cc = file_get_contents( $base . '/pages/contact.html' );
if ( $c ) { wp_update_post( array( 'ID' => $c->ID, 'post_content' => wp_slash( $cc ) ) ); $cid = $c->ID; }
else { $cid = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Contact', 'post_name' => 'contact', 'post_content' => wp_slash( $cc ) ) ); }
update_post_meta( $cid, 'nzm_tagline', 'Call, visit or write to us – we are open 24/7 for emergencies.' );
echo "contact $cid\n";
