<?php
// All Departments page -> searchable directory; old group pages -> directory filtered to their group;
// header menu group items -> /all-departments/?group=<group>. Backs up everything it changes. Staging only.
if ( strpos( home_url(), 'staging.nizamiye.ng' ) === false ) { exit( "not staging\n" ); }
$bak = getenv( 'HOME' ) . '/nzm-backups'; if ( ! is_dir( $bak ) ) { mkdir( $bak, 0700 ); }
$ts  = gmdate( 'Ymd-His' );
$wa  = 'https://api.whatsapp.com/send?phone=2348056339444';
$guide = '<!-- wp:html -->' . "\n" . '<div class="nzm-dp__book"><div><h2>Not sure which department you need?</h2><p>Tell our patient team what you are experiencing and we will book you with the right specialist. In an emergency, come straight to our Emergency Department – we are open 24/7.</p></div><p class="nzm-dp__bookbtns"><a class="nzm-btn nzm-btn--wa" href="' . $wa . '">WhatsApp us</a><a class="nzm-btn nzm-btn--ghost-light" href="tel:+2348056339444">Call 0805 633 9444</a></p></div>' . "\n" . '<!-- /wp:html -->';
$lead = '<!-- wp:paragraph {"className":"nzm-lead"} -->' . "\n" . '<p class="nzm-lead">Nizamiye Hospital brings more than twenty medical specialties together under one roof, supported by modern diagnostics, operating theatres and 24/7 emergency care. Search or choose a group to find the right department.</p>' . "\n" . '<!-- /wp:paragraph -->';
$pages = array(
	'all-departments'      => '',
	'surgical-departments' => 'surgical',
	'internal-branches'    => 'internal-medicine',
	'units'                => 'diagnostics-units',
);
foreach ( $pages as $slug => $group ) {
	$p = get_page_by_path( $slug );
	if ( ! $p ) { echo "skip $slug\n"; continue; }
	file_put_contents( "$bak/page-$slug-$ts.html", $p->post_content );
	$sc = $group ? '[nzm_dept_directory group="' . $group . '" base="/all-departments/"]' : '[nzm_dept_directory]';
	$c  = $lead . "\n\n<!-- wp:shortcode -->\n" . $sc . "\n<!-- /wp:shortcode -->\n\n" . $guide;
	wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( $c ) ) );
	echo "page $slug" . ( $group ? " (filtered: $group)" : '' ) . "\n";
}
$nav = get_post( 7718 );
if ( $nav && 'wp_navigation' === $nav->post_type ) {
	file_put_contents( "$bak/nav-7718-$ts.html", $nav->post_content );
	$c = $nav->post_content; $n = 0;
	foreach ( array_keys( nzm_departments() ) as $g ) {
		$lbl = substr( wp_json_encode( $g ), 1, -1 );
		$c = preg_replace( '/(<!-- wp:navigation-submenu \{"label":"' . preg_quote( $lbl, '/' ) . '"[^}]*?"url":")[^"]*(")/', '${1}/all-departments/?group=' . sanitize_title( $g ) . '$2', $c, 1, $k );
		$n += $k;
	}
	wp_update_post( array( 'ID' => 7718, 'post_content' => wp_slash( $c ) ) );
	echo "menu: $n group links now open the filtered directory\n";
}
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
